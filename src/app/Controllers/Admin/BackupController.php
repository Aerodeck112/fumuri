<?php
declare(strict_types=1);

namespace Fumuri\Controllers\Admin;

use Fumuri\Core\App;
use Fumuri\Core\Auth;
use Fumuri\Core\Request;
use Fumuri\Services\Backup;

final class BackupController extends AdminController
{
    public function index(Request $req): string
    {
        $rows = App::db()->all('SELECT b.*, a.name AS admin_name FROM backups b LEFT JOIN admins a ON a.id = b.admin_id ORDER BY b.id DESC LIMIT 60');
        foreach ($rows as &$r) {
            $r['exists'] = is_file(Backup::dir() . '/' . $r['file']);
        }
        return $this->view('backup', [
            'title' => 'Backup',
            'rows' => $rows,
            'free' => @disk_free_space(App::storage()) ?: null,
            'uploadsSize' => $this->dirSize(App::root('uploads')),
        ]);
    }

    private function dirSize(string $dir): int
    {
        $n = 0;
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)) as $f) {
            $n += $f->isFile() ? $f->getSize() : 0;
        }
        return $n;
    }

    public function create(Request $req): never
    {
        try {
            $b = Backup::create('manual', $req->str('note', 200) ?: null, $req->bool('uploads'));
        } catch (\Throwable $e) {
            $this->fail('backup', 'Backupul nu a putut fi creat: ' . $e->getMessage());
        }
        $this->audit('backup.created', 'backup', (int)$b['id']);
        $this->to('backup', 'Backup creat: ' . $b['file'] . '. Descarcă-l și păstrează o copie în afara serverului.');
    }

    /** Descarcare: arhiva contine date personale, deci doar pentru rolul cu permisiunea "backup". */
    public function download(Request $req): never
    {
        $b = Backup::find((int)$req->params['id']);
        if (!$b || !$b['exists']) {
            $this->fail('backup', 'Arhiva nu mai există pe server.');
        }
        $this->audit('backup.downloaded', 'backup', (int)$b['id']);
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="fumuri-' . $b['file'] . '"');
        header('Content-Length: ' . filesize($b['path']));
        header('Cache-Control: no-store');
        readfile($b['path']);
        exit;
    }

    public function restore(Request $req): never
    {
        $id = (int)$req->params['id'];
        $me = Auth::user();
        // Restaurarea inlocuieste toate datele: cerem din nou parola.
        if (!password_verify((string)$req->post('current', ''), $me['password_hash'])) {
            $this->fail('backup', 'Parola nu este corectă. Restaurarea nu a fost pornită.');
        }
        $b = Backup::find($id);
        if (!$b || !$b['exists']) {
            $this->fail('backup', 'Arhiva nu mai există pe server.');
        }
        Backup::maintenance(true);
        try {
            // Plasa de siguranta: starea curenta este salvata inainte de restaurare.
            Backup::create('pre-restore', 'Înainte de restaurarea ' . $b['file'], false);
            Backup::restore($id, $req->bool('uploads'));
        } catch (\Throwable $e) {
            Backup::maintenance(false);
            App::log('error', 'Restaurare esuata: ' . $e->getMessage());
            $this->fail('backup', 'Restaurarea a eșuat: ' . $e->getMessage());
        }
        Backup::maintenance(false);
        $this->audit('backup.restored', 'backup', $id);
        $this->to('backup', 'Datele au fost restaurate din ' . $b['file'] . '. Dacă parola contului tău era alta la data backupului, folosește-o la următoarea autentificare.', 'warning');
    }

    public function delete(Request $req): never
    {
        $id = (int)$req->params['id'];
        Backup::delete($id);
        $this->audit('backup.deleted', 'backup', $id);
        $this->to('backup', 'Backupul a fost șters.');
    }
}
