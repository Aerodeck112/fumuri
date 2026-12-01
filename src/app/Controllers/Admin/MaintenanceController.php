<?php
declare(strict_types=1);

namespace Fumuri\Controllers\Admin;

use Fumuri\Core\App;
use Fumuri\Core\Request;
use Fumuri\Core\Response;
use Fumuri\Core\Settings;
use Fumuri\Services\Maintenance;

/**
 * Mentenanta: mod de mentenanta cu mesaj propriu, starea sistemului, verificari, unelte, backup automat, jurnale.
 */
final class MaintenanceController extends AdminController
{
    public function index(Request $req): string
    {
        return $this->view('maintenance/index', [
            'title' => 'Mentenanță',
            'on' => Maintenance::isOn(),
            'flag' => Maintenance::flagData(),
            'mTitle' => (string)Settings::get('maintenance.title', Maintenance::defaultTitle()),
            'mMessage' => (string)Settings::get('maintenance.message', Maintenance::defaultMessage()),
            'health' => Maintenance::health(),
            'status' => Maintenance::status(),
            'logs' => Maintenance::logs(),
            'auto' => [
                'mode' => (string)Settings::get('maintenance.auto_backup', 'off'),
                'uploads' => Settings::bool('maintenance.auto_backup_uploads', false),
                'log_days' => max(30, Settings::int('maintenance.log_days', 120)),
                'last' => (string)App::db()->val("SELECT MAX(created_at) FROM backups WHERE kind = 'auto'"),
            ],
        ]);
    }

    /** Salveaza textele si porneste / opreste modul de mentenanta, sau salveaza setarile de intretinere automata. */
    public function mode(Request $req): never
    {
        $action = $req->str('action', 12);
        if ($action === 'auto') {
            $mode = $req->str('auto_backup', 10);
            Settings::set('maintenance.auto_backup', in_array($mode, ['daily', 'weekly'], true) ? $mode : 'off');
            Settings::set('maintenance.auto_backup_uploads', $req->bool('auto_backup_uploads'));
            Settings::set('maintenance.log_days', max(30, min(730, $req->int('log_days'))));
            $this->audit('maintenance.auto', 'settings', null, ['auto_backup' => $mode]);
            $this->to('mentenanta#automat', 'Setările de întreținere automată au fost salvate.');
        }
        $title = $req->str('title', 120);
        $message = $req->str('message', 400);
        if ($title === '') {
            $this->fail('mentenanta', 'Scrie titlul afișat vizitatorilor.');
        }
        Settings::set('maintenance.title', $title);
        Settings::set('maintenance.message', $message);
        if ($action === 'on' || $action === 'off') {
            Maintenance::setMode($action === 'on');
            $this->audit('maintenance.' . $action);
            $this->to('mentenanta', $action === 'on'
                ? 'Modul de mentenanță este activ: vizitatorii văd pagina de așteptare. Tu, fiind autentificat, vezi site-ul normal.'
                : 'Modul de mentenanță a fost dezactivat. Site-ul este din nou public.', $action === 'on' ? 'warning' : 'success');
        }
        if (Maintenance::isOn()) {
            Maintenance::setMode(true); // actualizeaza textele paginii afisate
        }
        $this->to('mentenanta', 'Textele paginii de mentenanță au fost salvate.');
    }

    public function task(Request $req): never
    {
        $task = $req->str('task', 20);
        if (!isset(Maintenance::TASKS[$task])) {
            $this->fail('mentenanta#unelte', 'Unealtă necunoscută.');
        }
        try {
            $msg = Maintenance::task($task);
        } catch (\Throwable $e) {
            App::log('error', 'Mentenanta/' . $task . ': ' . $e->getMessage());
            $this->fail('mentenanta#unelte', 'Operațiunea a eșuat: ' . $e->getMessage());
        }
        $this->audit('maintenance.task', null, null, ['task' => $task]);
        $this->to('mentenanta#unelte', $msg);
    }

    public function log(Request $req): string
    {
        $name = (string)$req->get('f', '');
        $path = Maintenance::logPath($name);
        if ($path === null) {
            $this->fail('mentenanta#jurnale', 'Jurnalul nu există.');
        }
        $filter = mb_substr(trim((string)$req->get('q', '')), 0, 80);
        return $this->view('maintenance/log', [
            'title' => 'Jurnal: ' . $name,
            'name' => $name,
            'filter' => $filter,
            'lines' => Maintenance::tail($path, 400, $filter),
            'size' => (int)filesize($path),
            'mtime' => (int)filemtime($path),
            'logs' => Maintenance::logs(),
        ]);
    }

    public function downloadLog(Request $req): never
    {
        $name = (string)$req->get('f', '');
        $path = Maintenance::logPath($name);
        if ($path === null) {
            $this->fail('mentenanta#jurnale', 'Jurnalul nu există.');
        }
        $this->audit('maintenance.log_download', null, null, ['file' => $name]);
        // Cel mult ultimii 5 MB, ca descarcarea sa nu depaseasca memoria.
        $size = (int)filesize($path);
        $fh = fopen($path, 'rb');
        if ($size > 5242880) {
            fseek($fh, -5242880, SEEK_END);
        }
        $data = (string)stream_get_contents($fh);
        fclose($fh);
        Response::download($data, $name, 'text/plain; charset=utf-8');
    }
}
