<?php
declare(strict_types=1);

namespace Fumuri\Controllers\Admin;

use Fumuri\Core\App;
use Fumuri\Core\Auth;
use Fumuri\Core\I18n;
use Fumuri\Core\Mailer;
use Fumuri\Core\RateLimiter;
use Fumuri\Core\Request;
use Fumuri\Core\Settings;
use Fumuri\Core\View;

/** Trimiterea emailurilor (SMTP / mail()), sabloanele editabile si jurnalul de trimiteri. */
final class EmailsController extends AdminController
{
    public const DRIVERS = ['mail' => 'Funcția mail() a serverului', 'smtp' => 'SMTP', 'log' => 'Doar jurnal (test)'];
    public const ENCRYPTIONS = ['ssl' => 'SSL (de obicei portul 465)', 'tls' => 'STARTTLS (de obicei portul 587)', 'none' => 'Fără criptare'];

    /** Taguri permise in corpul sabloanelor de email. */
    private const TEMPLATE_TAGS = '<h1><h2><h3><p><br><strong><b><em><i><u><a><ul><ol><li><table><thead><tbody><tr><th><td><hr><span><small><div><blockquote>';

    public function index(Request $req): string
    {
        $db = App::db();
        $notify = Settings::get('orders.notify_emails', []);
        $pass = Settings::secret('mail.pass');
        $old = $this->old();
        $form = (string)($old['_form'] ?? '');
        $s = [
            'driver' => (string)Settings::get('mail.driver', 'mail'),
            'host' => (string)Settings::get('mail.host', ''),
            'port' => (string)Settings::get('mail.port', ''),
            'encryption' => (string)Settings::get('mail.encryption', 'ssl'),
            'user' => (string)Settings::get('mail.user', ''),
            'from_name' => (string)Settings::get('mail.from_name', ''),
            'from_email' => (string)Settings::get('mail.from_email', ''),
            'notify_emails' => implode(', ', is_array($notify) ? array_filter($notify, 'is_string') : []),
        ];
        return $this->view('emails', [
            'title' => 'Emailuri și notificări',
            's' => $form === 'settings' ? array_filter($old, 'is_string') + $s : $s,
            'passSet' => $pass !== '',
            'passLast4' => $pass !== '' ? mb_substr($pass, -4) : '',
            'auto' => [
                'reminder_enabled' => Settings::bool('automation.reminder_enabled', false),
                'reminder_hour' => Settings::int('automation.reminder_hour', 17),
                'review_enabled' => Settings::bool('automation.review_enabled', false),
                'review_delay_hours' => Settings::int('automation.review_delay_hours', 24),
                'review_url' => (string)Settings::get('business.review_url', ''),
                'cronOk' => ($lr = (string)Settings::get('cron.last_run', '')) !== '' && time() - (int)strtotime($lr) < 3600,
                'sentReminders' => (int)$db->val('SELECT COUNT(*) FROM orders WHERE reminder_sent_at IS NOT NULL'),
                'sentReviews' => (int)$db->val('SELECT COUNT(*) FROM orders WHERE review_sent_at IS NOT NULL'),
            ],
            'templates' => $db->all('SELECT * FROM email_templates ORDER BY name'),
            'oldTemplate' => $form === 'template' ? $old : [],
            'testTo' => $form === 'test' ? (string)($old['to'] ?? '') : (string)(Auth::user()['email'] ?? ''),
            'log' => $db->all('SELECT * FROM email_log ORDER BY id DESC LIMIT 40'),
        ]);
    }

    public function settings(Request $req): never
    {
        $back = 'emailuri#setari';
        // Parola SMTP nu se pastreaza in sesiune pentru reafisare.
        $input = array_diff_key($_POST, ['mail_pass' => 1]) + ['_form' => 'settings'];

        $driver = $req->str('driver', 10);
        if (!isset(self::DRIVERS[$driver])) {
            $this->fail($back, 'Alege metoda de trimitere.', $input);
        }
        $host = mb_strtolower($req->str('host', 190));
        $portRaw = $req->str('port', 6);
        $enc = $req->str('encryption', 10);
        $user = $req->str('user', 190);
        if ($host !== '' && !preg_match('/^(?=.{1,190}$)[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)*$/', $host)) {
            $this->fail($back, 'Serverul SMTP trebuie să fie un nume de gazdă, de exemplu mail.domeniu.ro (fără „https://” și fără port).', $input);
        }
        if ($portRaw !== '' && (!preg_match('/^\d{1,5}$/', $portRaw) || (int)$portRaw < 1 || (int)$portRaw > 65535)) {
            $this->fail($back, 'Portul SMTP trebuie să fie un număr între 1 și 65535 (de obicei 465 sau 587).', $input);
        }
        if (!isset(self::ENCRYPTIONS[$enc])) {
            $this->fail($back, 'Alege tipul de criptare SMTP.', $input);
        }
        if (preg_match('/\s/', $user)) {
            $this->fail($back, 'Utilizatorul SMTP nu poate conține spații.', $input);
        }
        if ($driver === 'smtp' && ($host === '' || $portRaw === '')) {
            $this->fail($back, 'Pentru SMTP completează serverul și portul.', $input);
        }
        $fromName = $this->line($req->str('from_name', 100));
        $fromEmail = mb_strtolower($req->str('from_email', 190));
        if ($fromName === '') {
            $this->fail($back, 'Scrie numele expeditorului (de exemplu numele restaurantului).', $input);
        }
        if (!filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            $this->fail($back, 'Adresa expeditorului nu este o adresă de email validă.', $input);
        }
        $notify = [];
        foreach (preg_split('/[\s,;]+/', mb_strtolower($req->str('notify_emails', 2000)), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $addr) {
            if (!filter_var($addr, FILTER_VALIDATE_EMAIL) || mb_strlen($addr) > 190) {
                $this->fail($back, '„' . mb_substr($addr, 0, 80) . '” nu este o adresă de email validă. Separă adresele prin virgulă.', $input);
            }
            $notify[$addr] = $addr;
        }
        if (count($notify) > 10) {
            $this->fail($back, 'Poți seta cel mult 10 adrese care primesc comenzile noi.', $input);
        }
        $passRaw = $_POST['mail_pass'] ?? '';
        $pass = is_string($passRaw) ? $passRaw : '';
        $clear = $req->bool('mail_pass_clear');
        if ($clear && $pass !== '') {
            $this->fail($back, 'Ai bifat ștergerea parolei SMTP, dar ai scris și o parolă nouă. Alege una dintre ele.', $input);
        }
        if (strlen($pass) > 255 || preg_match('/[\x00-\x1F\x7F]/', $pass)) {
            $this->fail($back, 'Parola SMTP conține caractere nepermise sau este prea lungă.', $input);
        }

        Settings::set('mail.driver', $driver);
        Settings::set('mail.host', $host);
        Settings::set('mail.port', $portRaw !== '' ? (int)$portRaw : '');
        Settings::set('mail.encryption', $enc);
        Settings::set('mail.user', $user);
        Settings::set('mail.from_name', $fromName);
        Settings::set('mail.from_email', $fromEmail);
        Settings::set('orders.notify_emails', array_values($notify));
        if ($clear) {
            Settings::setSecret('mail.pass', '');
        } elseif ($pass !== '') {
            Settings::setSecret('mail.pass', $pass);
        }
        $this->audit('emails.settings_saved', 'setting', 'mail', [
            'driver' => $driver, 'host' => $host, 'port' => $portRaw, 'encryption' => $enc, 'from_email' => $fromEmail,
            'notify_count' => count($notify), 'password' => $clear ? 'cleared' : ($pass !== '' ? 'updated' : 'unchanged'),
        ]);
        if (!$notify) {
            $this->to($back, 'Setările au fost salvate. Atenție: nicio adresă nu primește comenzile noi pe email.', 'warning');
        }
        if ($driver === 'log') {
            $this->to($back, 'Setările au fost salvate. În modul „Doar jurnal”, emailurile NU ajung la clienți – sunt doar salvate pe server.', 'warning');
        }
        $this->to($back, 'Setările de email au fost salvate. Trimite un email de test ca să verifici livrarea.');
    }

    /** Emailuri automate: reamintirea ridicarii si cererea de recenzie. */
    public function automation(Request $req): never
    {
        $url = trim($req->str('review_url', 400));
        if ($url !== '' && (!preg_match('#^https://#i', $url) || !filter_var($url, FILTER_VALIDATE_URL))) {
            $this->fail('emailuri#automate', 'Linkul pentru recenzii trebuie să fie o adresă completă care începe cu https://.');
        }
        if ($req->bool('review_enabled') && $url === '') {
            $this->fail('emailuri#automate', 'Pentru cererea de recenzie completează linkul către pagina de recenzii (de exemplu linkul din Google Business Profile).');
        }
        Settings::set('automation.reminder_enabled', $req->bool('reminder_enabled'));
        Settings::set('automation.reminder_hour', max(0, min(23, $req->int('reminder_hour'))));
        Settings::set('automation.review_enabled', $req->bool('review_enabled'));
        Settings::set('automation.review_delay_hours', max(1, min(720, $req->int('review_delay_hours') ?: 24)));
        Settings::set('business.review_url', $url);
        $this->audit('emails.automation_saved', 'setting', 'automation', ['reminder' => $req->bool('reminder_enabled'), 'review' => $req->bool('review_enabled')]);
        $this->to('emailuri#automate', 'Emailurile automate au fost salvate.');
    }

    public function template(Request $req): never
    {
        $db = App::db();
        $key = $req->str('key', 60);
        $tpl = preg_match('/^[a-z0-9_]{1,60}$/', $key) ? $db->one('SELECT `key`, name FROM email_templates WHERE `key` = ?', [$key]) : null;
        if (!$tpl) {
            $this->fail('emailuri#sabloane', 'Șablonul nu există.');
        }
        $back = 'emailuri#sablon-' . $key;
        $input = $_POST + ['_form' => 'template'];
        $subject = $this->line($req->str('subject', 251));
        if ($subject === '' || mb_strlen($subject) > 250) {
            $this->fail($back, 'Subiectul este obligatoriu și poate avea cel mult 250 de caractere.', $input);
        }
        $raw = $_POST['body'] ?? '';
        if (!is_string($raw) || !mb_check_encoding($raw, 'UTF-8') || mb_strlen($raw) > 60000) {
            $this->fail($back, 'Conținutul șablonului nu este valid sau este prea lung (maximum 60.000 de caractere).', $input);
        }
        $body = self::sanitizeTemplate($raw);
        if (trim(strip_tags($body)) === '') {
            $this->fail($back, 'Șablonul nu poate fi gol. Dacă nu vrei să se trimită acest email, debifează „Activ”.', $input);
        }
        $active = $req->bool('is_active') ? 1 : 0;
        // Versiunile in maghiara si engleza (doar pentru emailurile trimise clientilor).
        // Gol sau identic cu traducerea implicita = se foloseste traducerea implicita.
        $trOps = [];
        $trIn = is_array($_POST['tr'] ?? null) && !Mailer::isInternal($key) ? $_POST['tr'] : [];
        foreach (array_diff(array_keys(I18n::SUPPORTED), [I18n::DEFAULT]) as $loc) {
            if (!is_array($trIn[$loc] ?? null)) {
                continue;
            }
            $def = I18n::defaults('emails', $loc)[$key] ?? [];
            $trSubject = is_string($trIn[$loc]['subject'] ?? null) ? $this->line(mb_substr($trIn[$loc]['subject'], 0, 251)) : '';
            $trRaw = $trIn[$loc]['body'] ?? '';
            if (mb_strlen($trSubject) > 250 || !is_string($trRaw) || !mb_check_encoding($trRaw, 'UTF-8') || mb_strlen($trRaw) > 60000) {
                $this->fail($back, 'Traducerea (' . strtoupper($loc) . ') nu este validă sau este prea lungă.', $input);
            }
            $trBody = trim(strip_tags($trRaw)) === '' ? '' : self::sanitizeTemplate($trRaw);
            $trOps[] = [$loc, 'email.' . $key . '.subject', $trSubject === (string)($def['subject'] ?? '') ? '' : $trSubject];
            $trOps[] = [$loc, 'email.' . $key . '.body', $trBody === '' || $trBody === self::sanitizeTemplate((string)($def['body'] ?? '')) ? '' : $trBody];
        }
        $db->update('email_templates', ['subject' => $subject, 'body' => $body, 'is_active' => $active, 'updated_at' => now()], '`key` = ?', [$key]);
        foreach ($trOps as [$loc, $trKey, $val]) {
            I18n::saveOverride($loc, $trKey, $val);
        }
        $this->audit('emails.template_saved', 'email_template', $key, ['is_active' => $active]);
        $this->to($back, 'Șablonul „' . $tpl['name'] . '” a fost salvat.' . ($active ? '' : ' Este inactiv: acest email nu se mai trimite.'), $active ? 'success' : 'warning');
    }

    public function test(Request $req): never
    {
        $back = 'emailuri#test';
        $to = mb_strtolower($req->str('to', 190));
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $this->fail($back, 'Scrie o adresă de email validă la care să trimitem testul.', ['to' => $to, '_form' => 'test']);
        }
        if (!RateLimiter::hit('mail-test:' . (int)Auth::id(), 10, 600)) {
            $this->fail($back, 'Ai trimis prea multe emailuri de test. Încearcă din nou peste câteva minute.');
        }
        $driver = (string)Settings::get('mail.driver', 'mail');
        $subject = 'Test FUMURI';
        $html = View::partial('emails/layout', [
            'subject' => $subject,
            'body' => '<h1>Emailurile funcționează</h1><p>Acesta este un mesaj de test trimis din FUMURI Control Center, la ' . e(date('d.m.Y H:i')) . '.</p>'
                . '<p class="box">Dacă îl vezi în Inbox (nu în Spam), confirmările de comandă vor ajunge la clienți.</p>',
        ]);
        $ok = Mailer::send($to, $subject, $html, 'test');
        $this->audit('emails.test_sent', 'email', null, ['ok' => $ok, 'driver' => $driver]);
        if (!$ok) {
            $err = (string)App::db()->val("SELECT error FROM email_log WHERE recipient = ? AND status = 'failed' ORDER BY id DESC LIMIT 1", [$to]);
            $this->fail($back, 'Emailul de test nu a putut fi trimis.' . ($err !== '' ? ' Eroarea raportată: ' . mb_substr($err, 0, 300) : ' Verifică setările de mai sus.'), ['to' => $to, '_form' => 'test']);
        }
        if ($driver === 'log') {
            $this->to($back, 'Mod „Doar jurnal”: emailul de test a fost doar salvat pe server (storage/logs/mail), nu a fost trimis către ' . $to . '.', 'warning');
        }
        $this->to($back, 'Emailul de test a fost predat serverului de email pentru ' . $to . '. Verifică Inbox-ul și folderul Spam.');
    }

    /**
     * Curata HTML-ul unui sablon de email: pastreaza doar taguri de formatare si, dintre atribute,
     * doar `class` si `href` (sabloanele folosesc <p class="box"> si <a class="btn" href="{{order_url}}">).
     */
    public static function sanitizeTemplate(string $html): string
    {
        $html = str_replace(["\r\n", "\r"], "\n", $html);
        $html = (string)preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $html);
        $html = preg_replace('#<(script|style|iframe|object|embed|form|select|textarea|button|svg|math|noscript|template|title|head)\b[^>]*>.*?</\1\s*>#is', '', $html) ?? '';
        $html = strip_tags($html, self::TEMPLATE_TAGS);
        $html = (string)preg_replace_callback('#<([a-zA-Z][a-zA-Z0-9]*)\b([^<>]*)>#', static function (array $m): string {
            $tag = strtolower($m[1]);
            $class = '';
            $href = '';
            if (preg_match_all('/([a-zA-Z][a-zA-Z0-9_:-]*)\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'=<>`]+))/', $m[2], $attrs, PREG_SET_ORDER)) {
                foreach ($attrs as $a) {
                    $name = strtolower($a[1]);
                    $value = html_entity_decode($a[2] !== '' ? $a[2] : (($a[3] ?? '') !== '' ? $a[3] : ($a[4] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    if ($name === 'class' && $class === '') {
                        $class = trim((string)preg_replace('/[^A-Za-z0-9_ -]+/', '', $value));
                    } elseif ($name === 'href' && $tag === 'a' && $href === '') {
                        $value = trim((string)preg_replace('/[\x00-\x20]+/', '', $value));
                        // Doar adrese sigure: http(s), mailto, tel, variabile {{...}}, ancore si cai relative.
                        if (preg_match('#^(https?://|mailto:|tel:|/(?!/)|\#)#i', $value) || preg_match('#^\{\{[a-z0-9_]+\}\}([/?\#].*)?$#i', $value)) {
                            $href = $value;
                        }
                    }
                }
            }
            // Ordine fixa (class, apoi href): layout-ul emailurilor recunoaste exact <p class="box"> si <a class="btn" ...>.
            $keep = ($class !== '' ? ' class="' . $class . '"' : '')
                . ($href !== '' ? ' href="' . htmlspecialchars($href, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"' : '');
            return '<' . $tag . $keep . '>';
        }, $html);
        return trim($html);
    }

    private function line(string $v): string
    {
        return trim((string)preg_replace('/\s+/u', ' ', $v));
    }
}
