<?php
declare(strict_types=1);

namespace Fumuri\Services;

use Fumuri\Core\App;
use Fumuri\Core\Auth;
use PDO;
use ZipArchive;

/**
 * Backup si restaurare: baza de date (dump SQL generat din PHP, fara acces la shell)
 * + fisierele incarcate. Arhivele stau in storage/backups (inaccesibil din browser).
 */
final class Backup
{
    private const KEEP_AUTO = 8;
    /** Tabele al caror continut nu merita salvat. */
    private const SKIP_DATA = ['rate_limits'];

    public static function dir(): string
    {
        $d = App::storage('backups');
        if (!is_dir($d)) {
            mkdir($d, 0750, true);
        }
        return $d;
    }

    public static function maintenance(bool $on): void
    {
        $on ? Maintenance::lock() : Maintenance::unlock();
    }

    /**
     * Creeaza un backup. @return array randul din tabela backups
     * @throws \RuntimeException
     */
    public static function create(string $kind = 'manual', ?string $note = null, bool $withUploads = true): array
    {
        if (!class_exists(ZipArchive::class)) {
            throw new \RuntimeException('Extensia PHP „zip” nu este disponibilă pe server.');
        }
        @set_time_limit(300);
        $dir = self::dir();
        $name = 'backup-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.zip';
        $sqlFile = $dir . '/.' . $name . '.sql';
        $tables = self::dumpDatabase($sqlFile);
        $zip = new ZipArchive();
        if ($zip->open($dir . '/' . $name, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
            @unlink($sqlFile);
            throw new \RuntimeException('Nu pot crea arhiva de backup. Verifică permisiunile directorului storage/backups.');
        }
        $zip->addFile($sqlFile, 'database.sql');
        $files = 0;
        if ($withUploads) {
            $root = App::root('uploads');
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $f) {
                if ($f->isFile() && !$f->isLink()) {
                    $zip->addFile($f->getPathname(), 'uploads/' . str_replace('\\', '/', substr($f->getPathname(), strlen($root) + 1)));
                    $files++;
                }
            }
        }
        $zip->addFromString('backup.json', (string)json_encode([
            'app' => 'fumuri', 'version' => App::version(), 'created_at' => date('c'), 'kind' => $kind,
            'tables' => count($tables), 'table_names' => $tables, 'uploads' => $files, 'with_uploads' => $withUploads,
        ], JSON_PRETTY_PRINT));
        $ok = $zip->close();
        @unlink($sqlFile);
        if (!$ok) {
            throw new \RuntimeException('Scrierea arhivei de backup a eșuat (spațiu insuficient pe disc?).');
        }
        $id = App::db()->insert('backups', [
            'file' => $name, 'kind' => $kind, 'size_bytes' => (int)filesize($dir . '/' . $name), 'note' => $note ? mb_substr($note, 0, 255) : null,
            'admin_id' => Auth::id(), 'created_at' => now(),
        ]);
        self::prune();
        return App::db()->one('SELECT * FROM backups WHERE id = ?', [$id]);
    }

    /** Scrie dump-ul SQL: cate o instructiune pe linie. @return string[] tabelele salvate */
    private static function dumpDatabase(string $file): array
    {
        $pdo = App::db()->pdo;
        $fh = fopen($file, 'wb');
        if (!$fh) {
            throw new \RuntimeException('Nu pot scrie în storage/backups.');
        }
        fwrite($fh, "-- FUMURI backup " . date('c') . " v" . App::version() . "\nSET FOREIGN_KEY_CHECKS=0;\nSET NAMES utf8mb4;\n");
        $tables = $pdo->query('SHOW FULL TABLES WHERE Table_type = \'BASE TABLE\'')->fetchAll(PDO::FETCH_NUM);
        foreach ($tables as [$t]) {
            if (!preg_match('/^[A-Za-z0-9_]+$/', $t)) {
                continue;
            }
            $create = $pdo->query("SHOW CREATE TABLE `$t`")->fetch(PDO::FETCH_NUM)[1];
            fwrite($fh, "DROP TABLE IF EXISTS `$t`;\n" . str_replace(["\r", "\n"], ' ', $create) . ";\n");
            if (in_array($t, self::SKIP_DATA, true)) {
                continue;
            }
            $st = $pdo->query("SELECT * FROM `$t`", PDO::FETCH_NUM);
            $cols = [];
            for ($i = 0; $i < $st->columnCount(); $i++) {
                $cols[] = '`' . $st->getColumnMeta($i)['name'] . '`';
            }
            $batch = [];
            $flush = static function () use (&$batch, $fh, $t, $cols): void {
                if ($batch) {
                    fwrite($fh, "INSERT INTO `$t` (" . implode(',', $cols) . ') VALUES ' . implode(',', $batch) . ";\n");
                    $batch = [];
                }
            };
            while ($row = $st->fetch()) {
                $vals = [];
                foreach ($row as $v) {
                    if ($v === null) {
                        $vals[] = 'NULL';
                    } elseif (is_int($v) || is_float($v)) {
                        $vals[] = (string)$v;
                    } else {
                        // Valorile raman pe o singura linie (necesar la restaurare).
                        $vals[] = str_replace(["\n", "\r"], ['\n', '\r'], $pdo->quote((string)$v));
                    }
                }
                $batch[] = '(' . implode(',', $vals) . ')';
                if (count($batch) >= 100) {
                    $flush();
                }
            }
            $flush();
        }
        fwrite($fh, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($fh);
        return array_values(array_filter(array_map(static fn($t) => (string)$t[0], $tables), static fn($t) => (bool)preg_match('/^[A-Za-z0-9_]+$/', $t)));
    }

    public static function find(int $id): ?array
    {
        $b = App::db()->one('SELECT * FROM backups WHERE id = ?', [$id]);
        if (!$b || !preg_match('/^backup-[0-9]{8}-[0-9]{6}-[a-f0-9]{8}\.zip$/', $b['file'])) {
            return null;
        }
        $b['path'] = self::dir() . '/' . $b['file'];
        $b['exists'] = is_file($b['path']);
        return $b;
    }

    public static function delete(int $id): void
    {
        $b = self::find($id);
        if ($b) {
            @unlink($b['path']);
        }
        App::db()->delete('backups', 'id = ?', [$id]);
    }

    /** Pastreaza doar ultimele backupuri automate (cele manuale nu se sterg singure). */
    private static function prune(): void
    {
        // Pe fiecare tip in parte: backupurile automate zilnice nu elimina copiile facute inaintea actualizarilor.
        foreach (App::db()->col("SELECT DISTINCT kind FROM backups WHERE kind <> 'manual'") as $kind) {
            $old = App::db()->all('SELECT id FROM backups WHERE kind = ? ORDER BY id DESC LIMIT 200 OFFSET ' . self::KEEP_AUTO, [$kind]);
            foreach ($old as $r) {
                self::delete((int)$r['id']);
            }
        }
    }

    /**
     * Restaureaza baza de date (si, optional, fisierele incarcate) dintr-un backup.
     * @throws \RuntimeException
     */
    public static function restore(int $id, bool $withUploads = false): void
    {
        $b = self::find($id);
        if (!$b || !$b['exists']) {
            throw new \RuntimeException('Arhiva de backup nu mai există pe server.');
        }
        self::restoreFile($b['path'], $withUploads);
    }

    public static function restoreFile(string $path, bool $withUploads = false): void
    {
        @set_time_limit(600);
        $zip = new ZipArchive();
        if ($zip->open($path) !== true || $zip->locateName('database.sql') === false) {
            throw new \RuntimeException('Arhiva de backup este invalidă.');
        }
        $meta = json_decode((string)$zip->getFromName('backup.json'), true);
        if (!is_array($meta) || ($meta['app'] ?? '') !== 'fumuri') {
            $zip->close();
            throw new \RuntimeException('Arhiva nu este un backup FUMURI.');
        }
        $pdo = App::db()->pdo;
        $stream = $zip->getStream('database.sql');
        if (!$stream) {
            $zip->close();
            throw new \RuntimeException('Nu pot citi baza de date din backup.');
        }
        // Pastram tabela backups curenta (lista arhivelor de pe disc), restul se inlocuieste.
        $current = $pdo->query('SELECT * FROM backups')->fetchAll();
        // Tabelele aparute dupa crearea backupului (ex. de o migratie esuata) se elimina, pentru o restaurare exacta.
        if (!empty($meta['table_names']) && is_array($meta['table_names'])) {
            $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
            foreach ($pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_NUM) as [$t]) {
                if (preg_match('/^[A-Za-z0-9_]+$/', (string)$t) && !in_array($t, $meta['table_names'], true)) {
                    $pdo->exec("DROP TABLE `$t`");
                }
            }
        }
        try {
            while (($line = fgets($stream)) !== false) {
                $line = rtrim($line, "\r\n");
                if ($line === '' || str_starts_with($line, '--')) {
                    continue;
                }
                $pdo->exec($line);
            }
        } finally {
            fclose($stream);
            $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
        }
        foreach ($current as $row) {
            $st = $pdo->prepare('INSERT IGNORE INTO backups (id, file, kind, size_bytes, note, admin_id, created_at) VALUES (?,?,?,?,?,?,?)');
            $st->execute([$row['id'], $row['file'], $row['kind'], $row['size_bytes'], $row['note'], $row['admin_id'], $row['created_at']]);
        }
        if ($withUploads) {
            $root = App::root('uploads');
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = (string)$zip->getNameIndex($i);
                if (!str_starts_with($name, 'uploads/') || str_ends_with($name, '/')) {
                    continue;
                }
                $rel = substr($name, 8);
                // Protectie ZIP Slip + doar imagini.
                if (!Updater::safeRelativePath($rel) || !preg_match('/\.(jpe?g|png|webp|avif|gif)$/i', $rel)) {
                    continue;
                }
                $dest = $root . '/' . $rel;
                is_dir(dirname($dest)) || mkdir(dirname($dest), 0755, true);
                $in = $zip->getStream($name);
                if ($in) {
                    $out = fopen($dest, 'wb');
                    stream_copy_to_stream($in, $out);
                    fclose($out);
                    fclose($in);
                }
            }
        }
        $zip->close();
        \Fumuri\Core\Settings::flush();
        // Daca backupul provine dintr-o versiune mai veche, aducem schema la zi.
        (new \Fumuri\Core\Migrator(App::db()))->migrate();
        Slots::recount();
    }
}
