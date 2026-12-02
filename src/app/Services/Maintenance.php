<?php
declare(strict_types=1);

namespace Fumuri\Services;

use Fumuri\Core\App;
use Fumuri\Core\I18n;
use Fumuri\Core\Migrator;
use Fumuri\Core\Settings;

/**
 * Mentenanta: sarcinile periodice (cron), backupul automat, verificarile de sanatate,
 * uneltele de intretinere si citirea jurnalelor.
 */
final class Maintenance
{
    /** Unelte care pot fi rulate manual din Control Center. */
    public const TASKS = [
        'cleanup' => ['Curățenie periodică', 'Eliberează rezervările neplătite expirate și șterge sesiunile, limitele și jurnalele vechi. Este aceeași sarcină pe care o rulează cron-ul.'],
        'recount' => ['Recalculează capacitatea', 'Reface numărul de comenzi rezervate pe fiecare zi și interval, din comenzile reale. Folosește-o dacă locurile afișate nu se potrivesc cu comenzile.'],
        'cache' => ['Golește memoria temporară', 'Șterge fișierele temporare și reîncarcă traducerile și codul compilat (OPcache).'],
        'images' => ['Regenerează imaginile lipsă', 'Creează variantele WebP care lipsesc pentru fotografiile încărcate.'],
        'optimize' => ['Optimizează baza de date', 'Rulează OPTIMIZE TABLE pe toate tabelele. Poate dura câteva zeci de secunde.'],
        'backup' => ['Backup acum', 'Creează un backup al bazei de date (fără fotografii). Îl găsești în modulul Backup.'],
    ];

    // ------------------------------------------------------------------ Mod de mentenanta

    public static function flag(): string
    {
        return App::storage('maintenance.flag');
    }

    public static function isOn(): bool
    {
        return is_file(self::flag());
    }

    /** Textele afisate vizitatorilor se scriu in fisierul-semnal, ca pagina sa nu depinda de baza de date. */
    public static function setMode(bool $on): void
    {
        if ($on) {
            $data = ['since' => date('c'), 'title' => self::defaultTitle(), 'message' => self::defaultMessage()];
            try {
                $data['title'] = (string)Settings::get('maintenance.title', $data['title']) ?: $data['title'];
                $data['message'] = (string)Settings::get('maintenance.message', $data['message']);
            } catch (\Throwable) {
                // baza de date indisponibila: raman textele implicite
            }
            file_put_contents(self::flag(), json_encode($data, JSON_UNESCAPED_UNICODE));
        } elseif (is_file(self::flag())) {
            unlink(self::flag());
        }
    }

    /**
     * Mentenanta automata pe durata unei actualizari sau restaurari: pe langa pagina de asteptare,
     * opreste si sarcina cron (baza de date poate fi incompleta). Daca administratorul pornise deja
     * mentenanta manual, ea ramane activa dupa deblocare.
     */
    public static function lock(): void
    {
        $manual = false;
        if (self::isOn()) {
            $j = json_decode((string)@file_get_contents(self::flag()), true);
            $manual = !is_array($j) || empty($j['lock']) || !empty($j['manual']);
        }
        $d = self::isOn() ? self::flagData() : ['since' => date('c'), 'title' => self::defaultTitle(), 'message' => self::defaultMessage()];
        file_put_contents(self::flag(), json_encode($d + ['lock' => true, 'manual' => $manual], JSON_UNESCAPED_UNICODE));
    }

    public static function unlock(): void
    {
        if (!self::isOn()) {
            return;
        }
        $j = json_decode((string)@file_get_contents(self::flag()), true);
        if (is_array($j) && !empty($j['manual'])) {
            unset($j['lock'], $j['manual']);
            file_put_contents(self::flag(), json_encode($j, JSON_UNESCAPED_UNICODE));
            return;
        }
        unlink(self::flag());
    }

    public static function isLocked(): bool
    {
        $j = json_decode((string)@file_get_contents(self::flag()), true);
        return is_array($j) && !empty($j['lock']);
    }

    public static function defaultTitle(): string
    {
        return 'Aprindem focul. Revenim în câteva minute.';
    }

    public static function defaultMessage(): string
    {
        return 'Site-ul este în curs de actualizare.';
    }

    /** @return array{since:?string,title:string,message:string} */
    public static function flagData(): array
    {
        $raw = (string)@file_get_contents(self::flag());
        $j = json_decode($raw, true);
        if (is_array($j)) {
            return ['since' => $j['since'] ?? null, 'title' => (string)($j['title'] ?? self::defaultTitle()), 'message' => (string)($j['message'] ?? self::defaultMessage())];
        }
        return ['since' => $raw !== '' ? trim($raw) : null, 'title' => self::defaultTitle(), 'message' => self::defaultMessage()];
    }

    // ------------------------------------------------------------------ Sarcini periodice

    /**
     * Curatenia periodica (cron sau manual).
     * @return array<string,int> ce s-a facut
     */
    public static function run(): array
    {
        $db = App::db();
        $out = ['expired_holds' => Orders::expireHolds(50)];
        $n = 0;
        foreach (glob(App::storage('sessions/sess_*')) ?: [] as $f) {
            if (@filemtime($f) < time() - 86400 * 2) {
                @unlink($f) && $n++;
            }
        }
        $out['sessions_removed'] = $n;
        $out['rate_limits_removed'] = $db->run('DELETE FROM rate_limits WHERE expires_at < ?', [time() - 3600])->rowCount();
        $db->run('DELETE FROM webhook_events WHERE created_at < ?', [date('Y-m-d H:i:s', time() - 86400 * 90)]);
        $db->run('DELETE FROM email_log WHERE created_at < ?', [date('Y-m-d H:i:s', time() - 86400 * 180)]);
        $db->run('DELETE FROM audit_log WHERE created_at < ?', [date('Y-m-d H:i:s', time() - 86400 * 365)]);
        $db->run('UPDATE loyalty_accounts SET login_token_hash = NULL, login_token_expires = NULL WHERE login_token_expires IS NOT NULL AND login_token_expires < ?', [now()]);
        $logs = 0;
        $keep = max(30, Settings::int('maintenance.log_days', 120));
        foreach (array_merge(glob(App::storage('logs/*.log')) ?: [], glob(App::storage('logs/mail/*')) ?: []) as $f) {
            if (is_file($f) && @filemtime($f) < time() - 86400 * $keep) {
                @unlink($f) && $logs++;
            }
        }
        $out['logs_removed'] = $logs;
        $out['club_retried'] = Club::retryMissed();
        $auto = Automation::run();
        $out['reminders_sent'] = $auto['reminders'];
        $out['reviews_sent'] = $auto['reviews'];
        $out['newsletter_sent'] = Newsletter::sendBatch();
        $db->run("UPDATE gift_orders SET status = 'expired' WHERE status = 'pending' AND created_at < ?", [date('Y-m-d H:i:s', time() - 2 * 3600)]);
        $out['auto_backup'] = self::autoBackup() ? 1 : 0;
        Settings::set('maintenance.last_run', now());
        return $out;
    }

    /** Backup automat (zilnic / saptamanal), facut la prima rulare de dupa ora 3:00. */
    public static function autoBackup(): bool
    {
        $mode = (string)Settings::get('maintenance.auto_backup', 'off');
        if (!in_array($mode, ['daily', 'weekly'], true) || (int)date('G') < 3) {
            return false;
        }
        $last = (string)App::db()->val("SELECT MAX(created_at) FROM backups WHERE kind = 'auto'");
        $minAge = $mode === 'daily' ? 20 * 3600 : 6.5 * 86400;
        if ($last !== '' && time() - strtotime($last) < $minAge) {
            return false;
        }
        try {
            Backup::create('auto', 'Backup automat (' . ($mode === 'daily' ? 'zilnic' : 'săptămânal') . ')', Settings::bool('maintenance.auto_backup_uploads', false));
            return true;
        } catch (\Throwable $e) {
            App::log('error', 'Backup automat esuat: ' . $e->getMessage());
            return false;
        }
    }

    /** Ruleaza o unealta. @return string mesaj pentru administrator */
    public static function task(string $task): string
    {
        @set_time_limit(180);
        $db = App::db();
        switch ($task) {
            case 'cleanup':
                $r = self::run();
                return sprintf('Curățenie făcută: %d rezervări expirate eliberate, %d sesiuni vechi și %d fișiere de jurnal șterse.', $r['expired_holds'], $r['sessions_removed'], $r['logs_removed']);
            case 'recount':
                Slots::recount();
                return 'Capacitatea a fost recalculată din comenzile existente.';
            case 'cache':
                $n = 0;
                foreach (glob(App::storage('cache/*')) ?: [] as $f) {
                    if (is_file($f)) {
                        @unlink($f) && $n++;
                    }
                }
                I18n::flush();
                if (function_exists('opcache_reset')) {
                    @opcache_reset();
                }
                return 'Memoria temporară a fost golită (' . $n . ' fișiere).';
            case 'images':
                $made = 0;
                $missing = 0;
                foreach ($db->col('SELECT path FROM media ORDER BY id') as $path) {
                    $abs = Media::uploadsDir((string)$path);
                    if (!is_file($abs)) {
                        $missing++;
                        continue;
                    }
                    $base = preg_replace('/\.[a-z0-9]+$/i', '', $abs);
                    if (glob($base . '.w*.webp')) {
                        continue;
                    }
                    $img = @imagecreatefromstring((string)file_get_contents($abs));
                    if ($img) {
                        Media::makeVariants($img, $abs);
                        imagedestroy($img);
                        $made++;
                    }
                }
                return 'Imagini completate: ' . $made . '.' . ($missing ? ' Atenție: ' . $missing . ' fotografii din bibliotecă nu mai au fișierul pe server.' : '');
            case 'optimize':
                $n = 0;
                foreach ($db->col('SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type = ?', ['BASE TABLE']) as $t) {
                    if (preg_match('/^[A-Za-z0-9_]+$/', (string)$t)) {
                        $db->pdo->query('OPTIMIZE TABLE `' . $t . '`')->fetchAll();
                        $n++;
                    }
                }
                return 'Au fost optimizate ' . $n . ' tabele.';
            case 'backup':
                $b = Backup::create('manual', 'Backup din Mentenanță', false);
                return 'Backup creat: ' . $b['file'] . '.';
        }
        throw new \InvalidArgumentException('Unealtă necunoscută.');
    }

    // ------------------------------------------------------------------ Stare si verificari

    private static function dirSize(string $dir): int
    {
        if (!is_dir($dir)) {
            return 0;
        }
        $sum = 0;
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if ($f->isFile()) {
                $sum += $f->getSize();
            }
        }
        return $sum;
    }

    public static function bytes(int|float $b): string
    {
        $u = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        while ($b >= 1024 && $i < 4) {
            $b /= 1024;
            $i++;
        }
        return number_format($b, $i === 0 ? 0 : 1, ',', '.') . ' ' . $u[$i];
    }

    /** Informatii despre server si aplicatie. */
    public static function status(): array
    {
        $db = App::db();
        $size = $db->one('SELECT COALESCE(SUM(data_length + index_length),0) AS bytes, COUNT(*) AS n FROM information_schema.tables WHERE table_schema = DATABASE()');
        $free = @disk_free_space(FUMURI_ROOT);
        return [
            'Aplicație' => [
                'Versiune FUMURI' => App::version(),
                'Migrații restante' => (string)count((new Migrator($db))->pending()),
                'Ultima curățenie periodică' => self::ago((string)Settings::get('maintenance.last_run', '')),
                'Ultima rulare cron' => self::ago((string)Settings::get('cron.last_run', '')),
                'Plăți în așteptare (rezervări ținute)' => (string)(int)$db->val("SELECT COUNT(*) FROM orders WHERE status = 'pending_payment'"),
            ],
            'Server' => [
                'PHP' => PHP_VERSION . ' (' . PHP_SAPI . ')',
                'Bază de date' => (string)$db->val('SELECT VERSION()'),
                'Limită memorie / execuție' => ini_get('memory_limit') . ' / ' . ini_get('max_execution_time') . ' s',
                'Încărcare fișiere' => 'upload_max_filesize ' . ini_get('upload_max_filesize') . ', post_max_size ' . ini_get('post_max_size'),
                'OPcache' => function_exists('opcache_get_status') && @opcache_get_status(false) ? 'activ' : 'inactiv',
                'Fus orar' => date_default_timezone_get() . ' (' . date('d.m.Y H:i') . ')',
            ],
            'Spațiu' => [
                'Bază de date' => self::bytes((int)$size['bytes']) . ' în ' . (int)$size['n'] . ' tabele',
                'Fotografii (uploads/)' => self::bytes(self::dirSize(FUMURI_ROOT . '/uploads')),
                'Backupuri' => self::bytes(self::dirSize(Backup::dir())),
                'Jurnale' => self::bytes(self::dirSize(App::storage('logs'))),
                'Sesiuni active' => (string)count(glob(App::storage('sessions/sess_*')) ?: []),
                'Spațiu liber pe disc' => $free !== false ? self::bytes($free) : 'necunoscut',
            ],
        ];
    }

    private static function ago(string $sql): string
    {
        if ($sql === '' || !strtotime($sql)) {
            return 'niciodată';
        }
        $d = time() - strtotime($sql);
        $txt = $d < 90 ? 'acum câteva secunde' : ($d < 5400 ? 'acum ' . (int)round($d / 60) . ' min' : ($d < 172800 ? 'acum ' . (int)round($d / 3600) . ' ore' : 'acum ' . (int)round($d / 86400) . ' zile'));
        return date('d.m.Y H:i', strtotime($sql)) . ' (' . $txt . ')';
    }

    /**
     * Verificari de sanatate. @return array<int,array{level:string,label:string,text:string}>
     * level: ok | warn | error
     */
    public static function health(): array
    {
        $db = App::db();
        $out = [];
        $add = static function (string $level, string $label, string $text) use (&$out): void {
            $out[] = compact('level', 'label', 'text');
        };
        foreach (['storage' => App::storage(''), 'storage/logs' => App::storage('logs'), 'storage/sessions' => App::storage('sessions'), 'storage/backups' => Backup::dir(), 'uploads' => FUMURI_ROOT . '/uploads'] as $name => $dir) {
            if (!is_dir($dir) || !is_writable($dir)) {
                $add('error', 'Drepturi de scriere', 'Directorul ' . $name . '/ nu poate fi scris. Setează permisiunile 755 din File Manager.');
            }
        }
        if (!array_filter($out, static fn($c) => $c['label'] === 'Drepturi de scriere')) {
            $add('ok', 'Drepturi de scriere', 'Directoarele storage/ și uploads/ pot fi scrise.');
        }
        $pending = count((new Migrator($db))->pending());
        $add($pending ? 'error' : 'ok', 'Baza de date', $pending ? $pending . ' migrații neaplicate. Rulează-le din Actualizări.' : 'Structura bazei de date este la zi.');

        $cron = (string)Settings::get('cron.last_run', '');
        $age = $cron !== '' ? time() - (int)strtotime($cron) : null;
        if ($age === null) {
            $add('warn', 'Sarcina programată (cron)', 'Nu a rulat niciodată. Fără cron, curățenia se face doar la vizitele pe site. Vezi comanda în Setări generale.');
        } elseif ($age > 3600) {
            $add('warn', 'Sarcina programată (cron)', 'Ultima rulare a fost ' . self::ago($cron) . '. Verifică sarcina din cPanel → Cron Jobs.');
        } else {
            $add('ok', 'Sarcina programată (cron)', 'Rulează normal. Ultima rulare: ' . self::ago($cron) . '.');
        }

        $last = (string)$db->val('SELECT MAX(created_at) FROM backups');
        if ($last === '') {
            $add('error', 'Backup', 'Nu există niciun backup. Creează unul acum.');
        } elseif (time() - strtotime($last) > 7 * 86400) {
            $add('warn', 'Backup', 'Ultimul backup este din ' . self::ago($last) . '. Activează backupul automat sau creează unul.');
        } else {
            $add('ok', 'Backup', 'Ultimul backup: ' . self::ago($last) . '.');
        }

        $free = @disk_free_space(FUMURI_ROOT);
        if ($free !== false) {
            $add($free < 200 * 1048576 ? 'error' : ($free < 1024 * 1048576 ? 'warn' : 'ok'), 'Spațiu pe disc', 'Liber: ' . self::bytes($free) . ($free < 1024 * 1048576 ? '. Șterge backupurile vechi sau mărește spațiul contului.' : '.'));
        }

        $stuck = (int)$db->val("SELECT COUNT(*) FROM orders WHERE status = 'pending_payment' AND hold_expires_at IS NOT NULL AND hold_expires_at < ?", [date('Y-m-d H:i:s', time() - 1800)]);
        $add($stuck ? 'warn' : 'ok', 'Rezervări neplătite', $stuck ? $stuck . ' comenzi cu plata expirată nu au fost încă eliberate. Rulează „Curățenie periodică”.' : 'Nicio rezervare expirată în așteptare.');

        $errFile = App::storage('logs/php-' . date('Y-m') . '.log');
        $appErr = App::storage('logs/error-' . date('Y-m') . '.log');
        $recent = 0;
        foreach ([$errFile, $appErr] as $f) {
            if (is_file($f) && filemtime($f) > time() - 86400) {
                $recent += self::countSince($f, time() - 86400);
            }
        }
        $add($recent > 0 ? 'warn' : 'ok', 'Erori', $recent > 0 ? $recent . ' erori înregistrate în ultimele 24 de ore. Vezi jurnalele de mai jos.' : 'Nicio eroare în ultimele 24 de ore.');

        if (App::debug()) {
            $add('error', 'Mod de depanare', 'Este activ (debug). Pe un site public trebuie dezactivat din storage/config.php.');
        }
        if ((string)Settings::get('mail.driver', 'mail') === 'log') {
            $add('warn', 'Email', 'Emailurile nu se trimit: se salvează doar în jurnal. Configurează SMTP în Emailuri și notificări.');
        }
        if (is_dir(FUMURI_ROOT . '/install') && !is_file(App::storage('installed.lock'))) {
            $add('error', 'Installer', 'Lipsește fișierul storage/installed.lock: installerul poate fi rulat din nou. Șterge directorul install/.');
        }
        if (self::isOn()) {
            $add('warn', 'Mod de mentenanță', 'Este activ: vizitatorii văd pagina de așteptare.');
        }
        return $out;
    }

    /** Numara liniile de jurnal (care incep cu data) mai noi decat momentul dat. Citeste doar ultimii 512 KB. */
    private static function countSince(string $file, int $since): int
    {
        $n = 0;
        foreach (self::tail($file, 4000) as $line) {
            if (preg_match('/^\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})|^\[(\d{2}-[A-Za-z]{3}-\d{4} \d{2}:\d{2}:\d{2})/', $line, $m)) {
                $ts = strtotime($m[1] !== '' ? $m[1] : $m[2]);
                if ($ts && $ts >= $since) {
                    $n++;
                }
            }
        }
        return $n;
    }

    // ------------------------------------------------------------------ Jurnale

    /** @return array<int,array{name:string,size:int,mtime:int}> cele mai noi primele */
    public static function logs(): array
    {
        $out = [];
        foreach (glob(App::storage('logs/*.log')) ?: [] as $f) {
            $out[] = ['name' => basename($f), 'size' => (int)filesize($f), 'mtime' => (int)filemtime($f)];
        }
        usort($out, static fn($a, $b) => $b['mtime'] <=> $a['mtime']);
        return $out;
    }

    /** Calea unui jurnal, doar daca numele este in lista fisierelor existente (fara cai construite din cerere). */
    public static function logPath(string $name): ?string
    {
        foreach (self::logs() as $l) {
            if (hash_equals($l['name'], $name)) {
                return App::storage('logs/' . $l['name']);
            }
        }
        return null;
    }

    /** Ultimele linii ale unui fisier (citeste cel mult 512 KB de la sfarsit). @return string[] */
    public static function tail(string $file, int $lines = 300, string $filter = ''): array
    {
        $size = (int)@filesize($file);
        if ($size <= 0) {
            return [];
        }
        $fh = fopen($file, 'rb');
        if (!$fh) {
            return [];
        }
        $read = min($size, 524288);
        fseek($fh, -$read, SEEK_END);
        $chunk = (string)fread($fh, $read);
        fclose($fh);
        $rows = explode("\n", rtrim($chunk, "\n"));
        if ($read < $size) {
            array_shift($rows); // prima linie poate fi taiata
        }
        if ($filter !== '') {
            $rows = array_values(array_filter($rows, static fn($r) => mb_stripos($r, $filter) !== false));
        }
        return array_slice($rows, -$lines);
    }
}
