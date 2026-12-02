<?php
declare(strict_types=1);

namespace Fumuri\Controllers\Admin;

use Fumuri\Core\App;
use Fumuri\Core\Auth;
use Fumuri\Core\Request;
use Fumuri\Core\Settings;
use Fumuri\Services\Newsletter;
use Fumuri\Services\OrderException;

/** Campanii de email catre clientii cu acord de marketing, pe segmente. */
final class NewsletterController extends AdminController
{
    public function index(Request $req): string
    {
        $counts = [];
        foreach (array_keys(Newsletter::SEGMENTS) as $seg) {
            $counts[$seg] = Newsletter::countAudience($seg);
        }
        $lr = (string)Settings::get('cron.last_run', '');
        return $this->view('newsletter/index', [
            'title' => 'Campanii email',
            'rows' => App::db()->all('SELECT c.*, a.name AS admin_name FROM email_campaigns c LEFT JOIN admins a ON a.id = c.admin_id ORDER BY c.id DESC LIMIT 100'),
            'counts' => $counts,
            'cronOk' => $lr !== '' && time() - (int)strtotime($lr) < 3600,
            'driver' => (string)Settings::get('mail.driver', 'mail'),
            'batch' => max(5, min(200, Settings::int('newsletter.batch', 30))),
        ]);
    }

    public function form(Request $req): string
    {
        $id = (int)($req->params['id'] ?? 0);
        $c = $id ? Newsletter::find($id) : null;
        if ($id && !$c) {
            $this->fail('newsletter', 'Campania nu există.');
        }
        $old = $this->old();
        $counts = [];
        foreach (array_keys(Newsletter::SEGMENTS) as $seg) {
            $counts[$seg] = Newsletter::countAudience($seg);
        }
        return $this->view('newsletter/form', [
            'title' => $c ? 'Campanie: ' . $c['subject'] : 'Campanie nouă',
            'c' => $c,
            'v' => array_filter($old, 'is_string') + ($c ?? ['subject' => '', 'body' => '', 'segment' => 'toti']),
            'counts' => $counts,
            'progress' => $c && $c['status'] !== 'draft' ? Newsletter::progress($id) : null,
            'me' => Auth::user(),
        ]);
    }

    public function save(Request $req): never
    {
        $id = $req->int('id');
        $back = $id ? 'newsletter/' . $id : 'newsletter/nou';
        $c = $id ? Newsletter::find($id) : null;
        if ($id && (!$c || $c['status'] !== 'draft')) {
            $this->fail('newsletter', 'Doar o ciornă poate fi modificată.');
        }
        $subject = trim(preg_replace('/\s+/', ' ', $req->str('subject', 200)) ?? '');
        $body = $this->cleanHtml((string)($_POST['body'] ?? ''));
        $segment = $req->str('segment', 20);
        if (mb_strlen($subject) < 4) {
            $this->fail($back, 'Scrie subiectul emailului (minimum 4 caractere).', $_POST);
        }
        if (mb_strlen(trim(strip_tags($body))) < 20) {
            $this->fail($back, 'Scrie textul emailului (minimum 20 de caractere).', $_POST);
        }
        if (mb_strlen($body) > 60000) {
            $this->fail($back, 'Textul este prea lung.', $_POST);
        }
        if (!isset(Newsletter::SEGMENTS[$segment])) {
            $this->fail($back, 'Alege segmentul de clienți.', $_POST);
        }
        $data = ['subject' => $subject, 'body' => $body, 'segment' => $segment, 'updated_at' => now()];
        if ($id) {
            App::db()->update('email_campaigns', $data, 'id = ?', [$id]);
        } else {
            $id = App::db()->insert('email_campaigns', $data + ['status' => 'draft', 'admin_id' => Auth::id(), 'created_at' => now()]);
        }
        $this->audit('newsletter.saved', 'email_campaign', $id);
        $this->to('newsletter/' . $id, 'Ciorna a fost salvată. Trimite-ți un email de probă înainte de a o trimite clienților.');
    }

    public function test(Request $req): never
    {
        $id = (int)$req->params['id'];
        $c = Newsletter::find($id);
        $to = $req->str('to', 190);
        if (!$c) {
            $this->fail('newsletter', 'Campania nu există.');
        }
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $this->fail('newsletter/' . $id, 'Scrie o adresă de email validă pentru probă.');
        }
        if (!Newsletter::sendTest($c, $to, (string)(Auth::user()['name'] ?? ''))) {
            $this->fail('newsletter/' . $id, 'Emailul de probă nu a putut fi trimis. Verifică setările din Emailuri și notificări.');
        }
        $this->to('newsletter/' . $id, 'Am trimis emailul de probă la ' . $to . '.');
    }

    /** Porneste trimiterea catre clienti (cere parola, ca la celelalte actiuni care nu se pot anula). */
    public function send(Request $req): never
    {
        $id = (int)$req->params['id'];
        $me = Auth::user();
        if (!password_verify((string)$req->post('current', ''), (string)$me['password_hash'])) {
            $this->fail('newsletter/' . $id, 'Parola nu este corectă. Trimiterea nu a pornit.');
        }
        try {
            $n = Newsletter::start($id);
        } catch (OrderException $e) {
            $this->fail('newsletter/' . $id, $e->getMessage());
        }
        $this->audit('newsletter.started', 'email_campaign', $id, ['recipients' => $n]);
        $this->to('newsletter/' . $id, 'Trimiterea a pornit către ' . $n . ' ' . ($n === 1 ? 'client' : 'clienți') . '. Mesajele pleacă în loturi, la fiecare rulare cron.');
    }

    public function stop(Request $req): never
    {
        $id = (int)$req->params['id'];
        if (!Newsletter::cancel($id)) {
            $this->fail('newsletter/' . $id, 'Doar o campanie în curs de trimitere poate fi oprită.');
        }
        $this->audit('newsletter.cancelled', 'email_campaign', $id);
        $this->to('newsletter/' . $id, 'Trimiterea a fost oprită. Mesajele deja trimise nu pot fi retrase.', 'warning');
    }

    public function duplicate(Request $req): never
    {
        $c = Newsletter::find((int)$req->params['id']);
        if (!$c) {
            $this->fail('newsletter', 'Campania nu există.');
        }
        $id = App::db()->insert('email_campaigns', ['subject' => mb_substr($c['subject'], 0, 190) . ' (copie)', 'body' => $c['body'], 'segment' => $c['segment'], 'status' => 'draft', 'admin_id' => Auth::id(), 'created_at' => now()]);
        $this->to('newsletter/' . $id, 'Am creat o ciornă nouă pornind de la această campanie.');
    }

    public function delete(Request $req): never
    {
        $id = (int)$req->params['id'];
        $n = App::db()->run("DELETE FROM email_campaigns WHERE id = ? AND status = 'draft'", [$id])->rowCount();
        if (!$n) {
            $this->fail('newsletter/' . $id, 'Doar ciornele pot fi șterse. Campaniile trimise rămân în evidență.');
        }
        $this->audit('newsletter.deleted', 'email_campaign', $id);
        $this->to('newsletter', 'Ciorna a fost ștearsă.');
    }
}
