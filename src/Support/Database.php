<?php
declare(strict_types=1);

namespace App\Support;

use PDO;
use PDOException;
use PDOStatement;

/** Thin PDO wrapper: prepared statements everywhere, plus safe transactions. */
final class Database
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public static function connect(?string $dbName = null): self
    {
        $dbName ??= Config::get('DB_NAME', 'loyalty_rewards');
        $dsn = sprintf(
            'mysql:host=%s;port=%d;charset=utf8mb4%s',
            Config::get('DB_HOST', '127.0.0.1'),
            Config::int('DB_PORT', 3306),
            $dbName === '' ? '' : ';dbname=' . $dbName
        );
        $pdo = new PDO($dsn, Config::get('DB_USER', 'root'), Config::get('DB_PASS'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        // Keep NOW() in MySQL on the same clock as PHP.
        $pdo->exec("SET time_zone = '" . date('P') . "'");
        // XAMPP is lenient by default; make bad data an error on every machine.
        $pdo->exec("SET SESSION sql_mode = 'STRICT_ALL_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
        // Every read inside a transaction sees the latest committed data.
        $pdo->exec('SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED');
        return new self($pdo);
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    /** @param array<int|string,mixed> $params */
    public function run(string $sql, array $params = []): PDOStatement
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        return $statement;
    }

    /** @return array<string,mixed>|null */
    public function one(string $sql, array $params = []): ?array
    {
        $row = $this->run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    /** @return array<int,array<string,mixed>> */
    public function all(string $sql, array $params = []): array
    {
        return $this->run($sql, $params)->fetchAll();
    }

    /** @return mixed First column of the first row. */
    public function value(string $sql, array $params = [])
    {
        return $this->run($sql, $params)->fetchColumn();
    }

    public function insert(string $sql, array $params = []): int
    {
        $this->run($sql, $params);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Runs the callback atomically. If MySQL aborts it because of a deadlock
     * or lock timeout, the whole callback is retried.
     *
     * @return mixed Whatever the callback returns.
     */
    public function transaction(callable $callback, int $attempts = 3)
    {
        for ($attempt = 1; ; $attempt++) {
            $this->pdo->beginTransaction();
            try {
                $result = $callback($this);
                $this->pdo->commit();
                return $result;
            } catch (\Throwable $error) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                $retryable = $error instanceof PDOException
                    && in_array((int) ($error->errorInfo[1] ?? 0), [1205, 1213], true);
                if (!$retryable || $attempt >= $attempts) {
                    throw $error;
                }
                usleep(random_int(10000, 50000));
            }
        }
    }
}
