<?php
declare(strict_types=1);

namespace Fumuri\Core;

/**
 * Migratii versionate: app/migrations/NNNN_nume.php, fiecare returneaza
 * function(Db $db): void. Se aplica o singura data, in ordine.
 * Migratiile NU sterg si NU suprascriu date comerciale existente.
 */
final class Migrator
{
    public function __construct(private Db $db)
    {
    }

    private function ensureTable(): void
    {
        $this->db->pdo->exec('CREATE TABLE IF NOT EXISTS migrations (
            version VARCHAR(20) NOT NULL PRIMARY KEY,
            name VARCHAR(190) NOT NULL,
            applied_at DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    }

    /** @return array<string,string> version => file */
    public function available(): array
    {
        $out = [];
        foreach (glob(App::root('app/migrations/*.php')) ?: [] as $f) {
            if (preg_match('/^(\d{4})_(.+)\.php$/', basename($f), $m)) {
                $out[$m[1]] = $f;
            }
        }
        ksort($out);
        return $out;
    }

    public function applied(): array
    {
        $this->ensureTable();
        return $this->db->col('SELECT version FROM migrations ORDER BY version');
    }

    public function pending(): array
    {
        return array_diff_key($this->available(), array_flip($this->applied()));
    }

    /** Aplica migratiile restante. @return string[] lista migratiilor aplicate */
    public function migrate(?callable $log = null): array
    {
        $done = [];
        foreach ($this->pending() as $version => $file) {
            $fn = require $file;
            if (!is_callable($fn)) {
                throw new \RuntimeException('Migrație invalidă: ' . basename($file));
            }
            $log && $log('Aplic migrația ' . basename($file));
            $fn($this->db);
            $this->db->insert('migrations', ['version' => $version, 'name' => basename($file, '.php'), 'applied_at' => now()]);
            $done[] = basename($file);
        }
        Settings::flush();
        return $done;
    }
}
