<?php
declare(strict_types=1);

namespace Fumuri\Core;

use PHPMailer\PHPMailer\PHPMailer;

/**
 * Trimitere emailuri (SMTP sau functia mail() a serverului) pe baza de sabloane
 * editabile din administrare. Fiecare trimitere este jurnalizata.
 */
final class Mailer
{
    /** Inlocuieste {{cheie}} in sablon; valorile sunt escapate, cu exceptia celor marcate raw. */
    public static function renderTemplate(string $tpl, array $vars, array $rawKeys = []): string
    {
        return (string)preg_replace_callback('/\{\{\s*([a-z0-9_]+)\s*\}\}/i', static function ($m) use ($vars, $rawKeys) {
            $k = $m[1];
            if (!array_key_exists($k, $vars)) {
                return '';
            }
            return in_array($k, $rawKeys, true) ? (string)$vars[$k] : e($vars[$k]);
        }, $tpl);
    }

    /** Sabloanele trimise restaurantului: raman mereu in romana. */
    public static function isInternal(string $key): bool
    {
        return str_starts_with($key, 'admin_') || $key === 'contact_message';
    }

    /**
     * Subiectul si textul unui sablon in limba curenta: traducerea scrisa de administrator,
     * apoi cea implicita (app/content/i18n/emails.<limba>.php), apoi sablonul in romana.
     * @return array{0:string,1:string}
     */
    public static function localized(string $key, string $subject, string $body, ?string $locale = null): array
    {
        $locale ??= I18n::locale();
        if ($locale === I18n::DEFAULT || self::isInternal($key)) {
            return [$subject, $body];
        }
        $def = I18n::defaults('emails', $locale)[$key] ?? [];
        $s = trim(I18n::override($locale, 'email.' . $key . '.subject')) ?: (string)($def['subject'] ?? '');
        $b = trim(I18n::override($locale, 'email.' . $key . '.body')) ?: (string)($def['body'] ?? '');
        return [$s !== '' ? $s : $subject, $b !== '' ? $b : $body];
    }

    /** Trimite un email pe baza unui sablon din DB. Returneaza true la succes. */
    public static function sendTemplate(string $key, string $to, array $vars, array $rawKeys = [], ?int $orderId = null, ?string $replyTo = null): bool
    {
        $tpl = App::db()->one('SELECT * FROM email_templates WHERE `key` = ?', [$key]);
        if (!$tpl || !(int)$tpl['is_active']) {
            return false;
        }
        [$tplSubject, $tplBody] = self::localized($key, (string)$tpl['subject'], (string)$tpl['body']);
        $subject = html_entity_decode(self::renderTemplate($tplSubject, $vars), ENT_QUOTES, 'UTF-8');
        $body = self::renderTemplate($tplBody, $vars, $rawKeys);
        $html = View::partial('emails/layout', ['subject' => $subject, 'body' => $body]);
        return self::send($to, $subject, $html, $key, $orderId, $replyTo);
    }

    public static function send(string $to, string $subject, string $html, string $template = '', ?int $orderId = null, ?string $replyTo = null): bool
    {
        $to = trim($to);
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        $error = null;
        $ok = false;
        try {
            $m = new PHPMailer(true);
            $m->CharSet = 'UTF-8';
            $m->Encoding = 'base64';
            $driver = (string)Settings::get('mail.driver', 'mail');
            if ($driver === 'smtp' && Settings::get('mail.host')) {
                $m->isSMTP();
                $m->Host = (string)Settings::get('mail.host');
                $m->Port = Settings::int('mail.port', 465);
                $enc = (string)Settings::get('mail.encryption', 'ssl');
                $m->SMTPSecure = $enc === 'tls' ? PHPMailer::ENCRYPTION_STARTTLS : ($enc === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : '');
                $user = (string)Settings::get('mail.user', '');
                if ($user !== '') {
                    $m->SMTPAuth = true;
                    $m->Username = $user;
                    $m->Password = Settings::secret('mail.pass');
                }
                $m->Timeout = 12;
            } elseif ($driver === 'log') {
                // Mod de test: emailul este doar salvat in storage/logs/mail.
                $dir = App::storage('logs/mail');
                is_dir($dir) || @mkdir($dir, 0750, true);
                file_put_contents($dir . '/' . date('Ymd-His') . '-' . substr(md5($to . $subject . microtime()), 0, 8) . '.html', "<!-- To: {$to} | Subject: {$subject} -->\n" . $html);
                self::logRow($to, $subject, $template, 'sent', null, $orderId);
                return true;
            } else {
                $m->isMail();
            }
            $from = (string)Settings::get('mail.from_email', Settings::get('business.email', ''));
            if ($from === '') {
                $from = 'no-reply@' . (parse_url(App::origin(), PHP_URL_HOST) ?: 'localhost');
            }
            $m->setFrom($from, (string)Settings::get('mail.from_name', 'FUMURI'));
            $m->addAddress($to);
            if ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
                $m->addReplyTo($replyTo);
            }
            $m->isHTML(true);
            $m->Subject = $subject;
            $m->Body = $html;
            $m->AltBody = self::toText($html);
            $ok = $m->send();
        } catch (\Throwable $e) {
            $error = mb_substr($e->getMessage(), 0, 500);
            App::log('mail', 'Trimitere esuata catre ' . $to . ': ' . $error);
        }
        self::logRow($to, $subject, $template, $ok ? 'sent' : 'failed', $error, $orderId);
        return $ok;
    }

    private static function logRow(string $to, string $subject, string $template, string $status, ?string $error, ?int $orderId): void
    {
        try {
            App::db()->insert('email_log', [
                'recipient' => mb_substr($to, 0, 190),
                'subject' => mb_substr($subject, 0, 250),
                'template' => $template,
                'status' => $status,
                'error' => $error,
                'order_id' => $orderId,
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
        }
    }

    public static function toText(string $html): string
    {
        $t = preg_replace('#<(style|script)[^>]*>.*?</\1>#si', '', $html) ?? '';
        $t = preg_replace('#<br\s*/?>|</p>|</tr>|</h[1-6]>|</div>#i', "\n", $t) ?? '';
        $t = preg_replace('#<a[^>]+href="([^"]+)"[^>]*>(.*?)</a>#si', '$2 ($1)', $t) ?? '';
        $t = html_entity_decode(strip_tags($t), ENT_QUOTES, 'UTF-8');
        return trim((string)preg_replace("/[ \t]+\n|\n{3,}/", "\n\n", (string)preg_replace('/[ \t]{2,}/', ' ', $t)));
    }
}
