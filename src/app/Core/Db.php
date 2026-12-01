<?php
declare(strict_types=1);

namespace Fumuri\Core;

use PDO;
use PDOStatement;

/**
 * Wrapper PDO. Toate interogarile folosesc prepared statements reale
 * (emulare dezactivata) - protectie SQL injection.
 */
final class Db
{
    public PDO $pdo;
    private int $txDepth = 0;

    public function __construct(array $c)
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $c['host'] ?? 'localhost',
            (int)($c['port'] ?? 3306),
            $c['name'] ?? ''
        );
        $this->pdo = new PDO($dsn, $c['user'] ?? '', $c['pass'] ?? '', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ]);
        // Fusul orar al sesiunii MySQL = fusul orar PHP (Europe/Bucharest).
        $this->pdo->exec("SET time_zone = '" . date('P') . "', sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
    }

    public function run(string $sql, array $params = []): PDOStatement
    {
        $st = $this->pdo->prepare($sql);
        foreach (array_values($params) as $i => $v) {
            $type = match (true) {
                is_int($v) => PDO::PARAM_INT,
                is_bool($v) => PDO::PARAM_INT,
                $v === null => PDO::PARAM_NULL,
                default => PDO::PARAM_STR,
            };
            $st->bindValue($i + 1, is_bool($v) ? (int)$v : $v, $type);
        }
        $st->execute();
        return $st;
    }

    public function all(string $sql, array $params = []): array
    {
        return $this->run($sql, $params)->fetchAll();
    }

    public function one(string $sql, array $params = []): ?array
    {
        $r = $this->run($sql, $params)->fetch();
        return $r === false ? null : $r;
    }

    public function val(string $sql, array $params = []): mixed
    {
        $r = $this->run($sql, $params)->fetchColumn();
        return $r === false ? null : $r;
    }

    public function col(string $sql, array $params = []): array
    {
        return $this->run($sql, $params)->fetchAll(PDO::FETCH_COLUMN);
    }

    /** Insert; returneaza ID-ul. Numele coloanelor vin doar din cod, niciodata din input. */
    public function insert(string $table, array $data): int
    {
        $cols = array_keys($data);
        $sql = 'INSERT INTO `' . $table . '` (`' . implode('`,`', $cols) . '`) VALUES (' . rtrim(str_repeat('?,', count($cols)), ',') . ')';
        $this->run($sql, array_values($data));
        return (int)$this->pdo->lastInsertId();
    }

    public function update(string $table, array $data, string $where, array $whereParams = []): int
    {
        if (!$data) {
            return 0;
        }
        $set = implode(',', array_map(fn($c) => '`' . $c . '`=?', array_keys($data)));
        return $this->run('UPDATE `' . $table . '` SET ' . $set . ' WHERE ' . $where, [...array_values($data), ...$whereParams])->rowCount();
    }

    public function delete(string $table, string $where, array $params = []): int
    {
        return $this->run('DELETE FROM `' . $table . '` WHERE ' . $where, $params)->rowCount();
    }

    /** Tranzactie cu reincercare automata la deadlock (comenzi simultane). */
    public function tx(callable $fn, int $retries = 3): mixed
    {
        if ($this->txDepth > 0) {
            return $fn($this);
        }
        $attempt = 0;
        while (true) {
            $attempt++;
            $this->pdo->beginTransaction();
            $this->txDepth = 1;
            try {
                $res = $fn($this);
                $this->pdo->commit();
                $this->txDepth = 0;
                return $res;
            } catch (\Throwable $e) {
                $this->txDepth = 0;
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                $deadlock = $e instanceof \PDOException && in_array((int)($e->errorInfo[1] ?? 0), [1213, 1205], true);
                if ($deadlock && $attempt <= $retries) {
                    usleep(random_int(20000, 120000) * $attempt);
                    continue;
                }
                throw $e;
            }
        }
    }

    public function tableExists(string $table): bool
    {
        return (bool)$this->val('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?', [$table]);
    }
}
