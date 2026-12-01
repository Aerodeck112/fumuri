<?php
declare(strict_types=1);

namespace Fumuri\Controllers\Admin;

use Fumuri\Core\App;
use Fumuri\Core\Auth;
use Fumuri\Core\Migrator;
use Fumuri\Core\Request;
use Fumuri\Services\Backup;
use Fumuri\Services\Updater;

final class UpdatesController extends AdminController
{
    public function index(Request $req): string
    {
        $pending = is_file(Updater::pendingPath()) ? Updater::inspect(Updater::pendingPath()) : null;
        $migrator = new Migrator(App::db());
        return $this->view('updates', [
            'title' => 'Actualizări',
            'version' => App::version(),
            'pending' => $pending,
            'pendingSize' => $pending ? (int)filesize(Updater::pendingPath()) : 0,
            'pendingHash' => $pending ? hash_file('sha256', Updater::pendingPath()) : null,
            'maintenance' => is_file(App::storage('maintenance.flag')),
            'pendingMigrations' => array_map('basename', $migrator->pending()),
            'applied' => App::db()->all('SELECT * FROM migrations ORDER BY version'),
            'log' => App::db()->all('SELECT u.*, a.name AS admin_name FROM update_log u LEFT JOIN admins a ON a.id = u.admin_id ORDER BY u.id DESC LIMIT 15'),
            'keyOk' => strlen((string)base64_decode(Updater::publicKey(), true)) === 32,
            'maxUpload' => min($this->bytes((string)ini_get('upload_max_filesize')), $this->bytes((string)ini_get('post_max_size'))),
        ]);
    }

    private function bytes(string $v): int
    {
        $n = (int)$v;
        return match (strtolower(substr(trim($v), -1))) {
            'g' => $n * 1073741824, 'm' => $n * 1048576, 'k' => $n * 1024, default => $n,
        };
    }

    public function upload(Request $req): never
    {
        $f = $_FILES['package'] ?? null;
        if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
            $this->fail('actualizari', ($f['error'] ?? 0) === UPLOAD_ERR_INI_SIZE
                ? 'Pachetul depășește limita de încărcare a serverului. Mărește upload_max_filesize din cPanel (MultiPHP INI Editor) sau încarcă fișierul prin FTP în storage/updates/pending.zip.'
                : 'Alege fișierul ZIP de actualizare.');
        }
        if (!preg_match('/\.zip$/i', (string)$f['name'])) {
            $this->fail('actualizari', 'Pachetul de actualizare este un fișier .zip.');
        }
        $tmp = Updater::dir() . '/upload-' . bin2hex(random_bytes(6)) . '.zip';
        if (!move_uploaded_file($f['tmp_name'], $tmp)) {
            $this->fail('actualizari', 'Nu pot salva fișierul în storage/updates. Verifică permisiunile.');
        }
        $check = Updater::inspect($tmp);
        if (!$check['ok']) {
            @unlink($tmp);
            $this->audit('update.rejected', 'update', null, ['errors' => array_slice($check['errors'], 0, 3)]);
            $this->fail('actualizari', 'Pachetul a fost respins: ' . implode(' ', array_slice($check['errors'], 0, 3)));
        }
        rename($tmp, Updater::pendingPath());
        $this->audit('update.uploaded', 'update', null, ['version' => $check['manifest']['version']]);
        $this->to('actualizari', 'Pachetul pentru versiunea ' . $check['manifest']['version'] . ' a fost verificat (semnătură și integritate). Poți aplica actualizarea.');
    }

    public function apply(Request $req): never
    {
        $me = Auth::user();
        if (!password_verify((string)$req->post('current', ''), $me['password_hash'])) {
            $this->fail('actualizari', 'Parola nu este corectă. Actualizarea nu a fost pornită.');
        }
        if (!is_file(Updater::pendingPath())) {
            $this->fail('actualizari', 'Nu există niciun pachet în așteptare.');
        }
        $res = (new Updater())->apply();
        $this->audit($res['ok'] ? 'update.applied' : 'update.failed', 'update', null, ['version' => $res['version']]);
        if ($res['ok']) {
            $this->to('actualizari', 'Actualizarea la versiunea ' . $res['version'] . ' a fost aplicată.');
        }
        $this->fail('actualizari', 'Actualizarea a eșuat și aplicația a fost readusă la versiunea anterioară. Detalii în jurnalul de mai jos.');
    }

    public function discard(Request $req): never
    {
        @unlink(Updater::pendingPath());
        $this->to('actualizari', 'Pachetul în așteptare a fost șters.');
    }

    public function maintenance(Request $req): never
    {
        $on = $req->bool('on');
        \Fumuri\Services\Maintenance::setMode($on);
        $this->audit('maintenance.' . ($on ? 'on' : 'off'));
        $this->to('actualizari', $on ? 'Modul de mentenanță este activ: vizitatorii văd un mesaj de așteptare. Administrarea rămâne accesibilă.' : 'Modul de mentenanță a fost dezactivat.', $on ? 'warning' : 'success');
    }

    /** Aplica migratiile restante (ex. dupa copierea manuala a fisierelor prin FTP). */
    public function migrate(Request $req): never
    {
        try {
            Backup::create('pre-update', 'Înainte de migrații manuale', false);
            $done = (new Migrator(App::db()))->migrate();
        } catch (\Throwable $e) {
            $this->fail('actualizari', 'Migrațiile au eșuat: ' . $e->getMessage());
        }
        $this->audit('update.migrated', 'update', null, ['migrations' => $done]);
        $this->to('actualizari', $done ? 'Am aplicat ' . count($done) . ' migrații.' : 'Baza de date este deja la zi.');
    }
}
