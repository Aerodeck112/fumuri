<?php
declare(strict_types=1);

namespace Fumuri\Services;

use Fumuri\Core\App;
use Fumuri\Core\Auth;
use Fumuri\Core\Migrator;
use ZipArchive;

/**
 * Actualizari prin arhiva ZIP, fara reinstalare.
 *
 * Structura pachetului FUMURI-vX.Y.Z-update.zip:
 *   manifest.json   { name, version, min_version, requires_php, created_at, changelog[], files{cale: sha256}, delete[] }
 *   manifest.sig    semnatura Ed25519 (base64) a continutului exact al manifest.json
 *   files/...       fisierele aplicatiei, cu aceleasi cai relative ca pe server
 *
 * Garantii:
 *  - autenticitate: semnatura este verificata cu cheia publica din app/update_key.php;
 *  - integritate: SHA-256 pentru fiecare fisier, verificat inainte de extragere si dupa;
 *  - ZIP Slip: caile sunt validate strict si limitate la o lista de directoare permise;
 *  - datele comerciale nu sunt atinse: storage/ (configuratie, backupuri) si uploads/ (imagini) nu pot fi scrise;
 *  - recuperare: backup inaintea actualizarii + revenire automata la fisierele vechi in caz de eroare.
 */
final class Updater
{
    /** Singurele locuri in care o actualizare are voie sa scrie. */
    private const ALLOWED_PREFIXES = ['app/', 'assets/', 'vendor/', 'install/'];
    private const ALLOWED_ROOT_FILES = ['index.php', '.htaccess', 'favicon.ico', 'composer.json', 'composer.lock'];
    private const MAX_FILES = 6000;
    private const MAX_TOTAL_BYTES = 150 * 1024 * 1024;

    private array $log = [];

    public static function dir(): string
    {
        $d = App::storage('updates');
        if (!is_dir($d)) {
            mkdir($d, 0750, true);
        }
        return $d;
    }

    public static function pendingPath(): string
    {
        return self::dir() . '/pending.zip';
    }

    public static function publicKey(): string
    {
        $f = App::root('app/update_key.php');
        return is_file($f) ? (string)(require $f) : '';
    }

    /** Cale relativa sigura: fara "..", fara cale absoluta, fara caractere de control, fara backslash. */
    public static function safeRelativePath(string $p): bool
    {
        if ($p === '' || strlen($p) > 240 || $p[0] === '/' || str_contains($p, '\\') || str_contains($p, "\0") || preg_match('/[\x00-\x1F\x7F]/', $p)) {
            return false;
        }
        if (preg_match('#^[A-Za-z]:#', $p)) {
            return false;
        }
        foreach (explode('/', $p) as $seg) {
            if ($seg === '' || $seg === '.' || $seg === '..') {
                return false;
            }
        }
        return true;
    }

    public static function allowedTarget(string $p): bool
    {
        if (!self::safeRelativePath($p)) {
            return false;
        }
        if (in_array($p, self::ALLOWED_ROOT_FILES, true)) {
            return true;
        }
        foreach (self::ALLOWED_PREFIXES as $pre) {
            if (str_starts_with($p, $pre)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Verifica un pachet de actualizare fara a modifica nimic.
     * @return array{ok:bool,errors:string[],manifest:?array}
     */
    public static function inspect(string $zipPath): array
    {
        $errors = [];
        $manifest = null;
        if (!class_exists(ZipArchive::class)) {
            return ['ok' => false, 'errors' => ['Extensia PHP „zip” nu este disponibilă.'], 'manifest' => null];
        }
        if (!function_exists('sodium_crypto_sign_verify_detached')) {
            return ['ok' => false, 'errors' => ['Extensia PHP „sodium” nu este disponibilă.'], 'manifest' => null];
        }
        $zip = new ZipArchive();
        if (!is_file($zipPath) || $zip->open($zipPath, ZipArchive::RDONLY) !== true) {
            return ['ok' => false, 'errors' => ['Fișierul nu este o arhivă ZIP validă.'], 'manifest' => null];
        }
        try {
            $raw = $zip->getFromName('manifest.json');
            $sig = $zip->getFromName('manifest.sig');
            if ($raw === false || $sig === false) {
                return ['ok' => false, 'errors' => ['Arhiva nu este un pachet de actualizare FUMURI (lipsește manifestul sau semnătura).'], 'manifest' => null];
            }
            // 1) autenticitate
            $pk = base64_decode(self::publicKey(), true);
            $sigBin = base64_decode(trim((string)$sig), true);
            if ($pk === false || strlen($pk) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
                return ['ok' => false, 'errors' => ['Cheia publică de verificare lipsește din aplicație (app/update_key.php).'], 'manifest' => null];
            }
            if ($sigBin === false || strlen($sigBin) !== SODIUM_CRYPTO_SIGN_BYTES || !sodium_crypto_sign_verify_detached($sigBin, (string)$raw, $pk)) {
                return ['ok' => false, 'errors' => ['Semnătura pachetului nu este validă. Pachetul nu provine de la dezvoltator sau a fost modificat.'], 'manifest' => null];
            }
            $manifest = json_decode((string)$raw, true);
            if (!is_array($manifest) || ($manifest['name'] ?? '') !== 'fumuri' || !isset($manifest['version'], $manifest['files']) || !is_array($manifest['files'])) {
                return ['ok' => false, 'errors' => ['Manifestul pachetului este invalid.'], 'manifest' => null];
            }
            // 2) versiuni
            $ver = (string)$manifest['version'];
            if (!preg_match('/^\d+\.\d+\.\d+$/', $ver)) {
                $errors[] = 'Versiunea din manifest este invalidă.';
            } elseif (version_compare($ver, App::version(), '<=')) {
                $errors[] = 'Pachetul conține versiunea ' . $ver . ', iar pe server este deja instalată versiunea ' . App::version() . '.';
            }
            if (!empty($manifest['min_version']) && version_compare(App::version(), (string)$manifest['min_version'], '<')) {
                $errors[] = 'Această actualizare necesită cel puțin versiunea ' . $manifest['min_version'] . '. Instalează mai întâi actualizările intermediare.';
            }
            if (!empty($manifest['requires_php']) && version_compare(PHP_VERSION, (string)$manifest['requires_php'], '<')) {
                $errors[] = 'Actualizarea necesită PHP ' . $manifest['requires_php'] . ' sau mai nou (pe server: ' . PHP_VERSION . ').';
            }
            // 3) continut: fiecare intrare din arhiva trebuie sa fie declarata, permisa si intacta
            $declared = $manifest['files'];
            if (count($declared) > self::MAX_FILES) {
                $errors[] = 'Pachetul conține prea multe fișiere.';
            }
            foreach (array_keys($declared) as $path) {
                if (!is_string($path) || !self::allowedTarget($path)) {
                    $errors[] = 'Cale nepermisă în manifest: ' . mb_substr((string)$path, 0, 120);
                }
            }
            foreach (($manifest['delete'] ?? []) as $path) {
                if (!is_string($path) || !self::allowedTarget($path)) {
                    $errors[] = 'Cale de ștergere nepermisă: ' . mb_substr((string)$path, 0, 120);
                }
            }
            $seen = [];
            $total = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $st = $zip->statIndex($i);
                $name = (string)$st['name'];
                if ($name === 'manifest.json' || $name === 'manifest.sig' || str_ends_with($name, '/')) {
                    continue;
                }
                if (!str_starts_with($name, 'files/')) {
                    $errors[] = 'Fișier neașteptat în arhivă: ' . mb_substr($name, 0, 120);
                    continue;
                }
                $rel = substr($name, 6);
                // Legaturile simbolice sunt respinse (atribute externe UNIX: tip fisier 0120000).
                $opsys = 0;
                $attr = 0;
                if ($zip->getExternalAttributesIndex($i, $opsys, $attr) && $opsys === ZipArchive::OPSYS_UNIX && (($attr >> 16) & 0170000) === 0120000) {
                    $errors[] = 'Arhiva conține o legătură simbolică: ' . mb_substr($rel, 0, 120);
                    continue;
                }
                if (!isset($declared[$rel])) {
                    $errors[] = 'Fișier nedeclarat în manifest: ' . mb_substr($rel, 0, 120);
                    continue;
                }
                $total += (int)$st['size'];
                if ($total > self::MAX_TOTAL_BYTES) {
                    $errors[] = 'Pachetul este prea mare.';
                    break;
                }
                $stream = $zip->getStream($name);
                $ctx = hash_init('sha256');
                if ($stream) {
                    hash_update_stream($ctx, $stream);
                    fclose($stream);
                }
                if (!hash_equals(strtolower((string)$declared[$rel]), hash_final($ctx))) {
                    $errors[] = 'Fișier modificat sau corupt: ' . mb_substr($rel, 0, 120);
                }
                $seen[$rel] = true;
            }
            foreach (array_keys($declared) as $path) {
                if (!isset($seen[$path])) {
                    $errors[] = 'Fișier lipsă din arhivă: ' . mb_substr((string)$path, 0, 120);
                }
            }
        } finally {
            $zip->close();
        }
        $errors = array_slice(array_values(array_unique($errors)), 0, 20);
        return ['ok' => !$errors, 'errors' => $errors, 'manifest' => $manifest];
    }

    private function say(string $msg): void
    {
        $this->log[] = '[' . date('H:i:s') . '] ' . $msg;
    }

    /**
     * Aplica pachetul aflat in asteptare. @return array{ok:bool,log:string,version:?string}
     */
    public function apply(): array
    {
        @set_time_limit(600);
        @ignore_user_abort(true);
        $from = App::version();
        $zipPath = self::pendingPath();
        $check = self::inspect($zipPath);
        if (!$check['ok']) {
            return ['ok' => false, 'log' => implode("\n", $check['errors']), 'version' => null];
        }
        $m = $check['manifest'];
        $to = (string)$m['version'];
        $root = App::root();
        $stage = self::dir() . '/stage-' . bin2hex(random_bytes(5));
        $snapshot = self::dir() . '/rollback-' . bin2hex(random_bytes(5));
        $written = [];   // fisiere noi create
        $replaced = [];  // fisiere existente inlocuite sau sterse (copiate in $snapshot)
        $migrated = false;
        $backup = null;
        $ok = false;
        $this->say("Actualizare $from → $to");
        Backup::maintenance(true);
        $this->say('Mod de mentenanță activat.');
        try {
            // 1) backup complet al datelor
            $backup = Backup::create('pre-update', "Înainte de actualizarea $from → $to", false);
            $this->say('Backup al bazei de date creat: ' . $backup['file']);

            // 2) extragere in zona de pregatire + reverificare
            $zip = new ZipArchive();
            if ($zip->open($zipPath, ZipArchive::RDONLY) !== true) {
                throw new \RuntimeException('Nu pot deschide pachetul.');
            }
            mkdir($stage, 0750, true);
            foreach ($m['files'] as $rel => $sha) {
                $dest = $stage . '/' . $rel;
                is_dir(dirname($dest)) || mkdir(dirname($dest), 0750, true);
                $in = $zip->getStream('files/' . $rel);
                $out = fopen($dest, 'wb');
                if (!$in || !$out) {
                    throw new \RuntimeException('Nu pot extrage: ' . $rel);
                }
                stream_copy_to_stream($in, $out);
                fclose($in);
                fclose($out);
                if (!hash_equals(strtolower((string)$sha), hash_file('sha256', $dest))) {
                    throw new \RuntimeException('Fișier corupt după extragere: ' . $rel);
                }
            }
            $zip->close();
            $this->say(count($m['files']) . ' fișiere extrase și verificate.');

            // 3) verificarea permisiunilor inainte de a schimba ceva
            foreach (array_keys($m['files']) as $rel) {
                $target = $root . '/' . $rel;
                $dir = dirname($target);
                while (!is_dir($dir)) {
                    $dir = dirname($dir);
                }
                if ((is_file($target) && !is_writable($target)) || !is_writable($dir)) {
                    throw new \RuntimeException('Fără drept de scriere pentru: ' . $rel);
                }
            }

            // 4) inlocuirea fisierelor (cu copie de siguranta a celor vechi)
            mkdir($snapshot, 0750, true);
            foreach (array_keys($m['files']) as $rel) {
                $target = $root . '/' . $rel;
                if (is_link($target)) {
                    throw new \RuntimeException('Ținta este o legătură simbolică: ' . $rel);
                }
                if (is_file($target)) {
                    $keep = $snapshot . '/' . $rel;
                    is_dir(dirname($keep)) || mkdir(dirname($keep), 0750, true);
                    if (!copy($target, $keep)) {
                        throw new \RuntimeException('Nu pot salva versiunea veche: ' . $rel);
                    }
                    $replaced[] = $rel;
                } else {
                    is_dir(dirname($target)) || mkdir(dirname($target), 0755, true);
                    $written[] = $rel;
                }
                if (!copy($stage . '/' . $rel, $target)) {
                    throw new \RuntimeException('Nu pot scrie: ' . $rel);
                }
                @chmod($target, 0644);
            }
            foreach (($m['delete'] ?? []) as $rel) {
                $target = $root . '/' . $rel;
                if (is_file($target) && !is_link($target)) {
                    $keep = $snapshot . '/' . $rel;
                    is_dir(dirname($keep)) || mkdir(dirname($keep), 0750, true);
                    copy($target, $keep);
                    $replaced[] = $rel;
                    unlink($target);
                }
            }
            $this->say('Fișierele aplicației au fost actualizate (' . count($replaced) . ' înlocuite, ' . count($written) . ' noi).');
            if (function_exists('opcache_reset')) {
                @opcache_reset();
            }

            // 5) migratii ale bazei de date
            $migrated = true;
            $done = (new Migrator(App::db()))->migrate(fn(string $x) => $this->say($x));
            $this->say($done ? count($done) . ' migrații aplicate.' : 'Nicio migrație de aplicat.');
            $ok = true;
            $this->say("Actualizare finalizată: versiunea $to.");
        } catch (\Throwable $e) {
            $this->say('EROARE: ' . $e->getMessage());
            // revenire: fisierele vechi inapoi, fisierele noi sterse
            foreach ($replaced as $rel) {
                @copy($snapshot . '/' . $rel, $root . '/' . $rel);
            }
            foreach ($written as $rel) {
                @unlink($root . '/' . $rel);
            }
            $this->say('Fișierele au fost readuse la versiunea ' . $from . '.');
            if ($migrated && $backup) {
                try {
                    Backup::restore((int)$backup['id'], false);
                    $this->say('Baza de date a fost restaurată din backupul creat înaintea actualizării.');
                } catch (\Throwable $re) {
                    $this->say('ATENȚIE: restaurarea automată a bazei de date a eșuat: ' . $re->getMessage() . '. Restaurați manual backupul ' . $backup['file'] . '.');
                }
            }
            if (function_exists('opcache_reset')) {
                @opcache_reset();
            }
        } finally {
            self::rrmdir($stage);
            self::rrmdir($snapshot);
            Backup::maintenance(false);
            $this->say('Mod de mentenanță dezactivat.');
        }
        $log = implode("\n", $this->log);
        try {
            App::db()->insert('update_log', [
                'from_version' => $from, 'to_version' => $to, 'status' => $ok ? 'success' : 'failed', 'log' => $log,
                'admin_id' => Auth::id(), 'created_at' => now(),
            ]);
        } catch (\Throwable) {
        }
        App::log('update', ($ok ? 'OK ' : 'FAILED ') . "$from -> $to\n" . $log);
        if ($ok) {
            @unlink($zipPath);
        }
        return ['ok' => $ok, 'log' => $log, 'version' => $ok ? $to : null];
    }

    public static function rrmdir(string $dir): void
    {
        if (!is_dir($dir) || !str_starts_with(realpath($dir) ?: '', realpath(self::dir()) ?: '#')) {
            return;
        }
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($it as $f) {
            $f->isDir() && !$f->isLink() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
        }
        @rmdir($dir);
    }
}
