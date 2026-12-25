<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use RuntimeException;
use Throwable;

final class Database
{
    private static ?PDO $instance = null;
    private static array $config = [];

    public static function configure(array $dbConfig): void
    {
        self::$config = $dbConfig;
    }

    public static function get(): PDO
    {
        if (self::$instance === null) {
            if (empty(self::$config)) {
                $cfg = require dirname(__DIR__, 2) . '/config/config.php';
                self::$config = $cfg['db'];
            }
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                self::$config['host'],
                self::$config['port'],
                self::$config['name'],
                self::$config['charset']
            );
            try {
                self::$instance = new PDO($dsn, self::$config['user'], self::$config['pass'], [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]);
            } catch (Throwable $e) {
                throw new RuntimeException('Database connection failed: ' . $e->getMessage(), 0, $e);
            }
        }
        return self::$instance;
    }

    public static function transaction(callable $fn): mixed
    {
        $pdo = self::get();
        $started = !$pdo->inTransaction();
        if ($started) {
            $pdo->beginTransaction();
        }
        try {
            $result = $fn($pdo);
            if ($started) {
                $pdo->commit();
            }
            return $result;
        } catch (Throwable $e) {
            if ($started && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function fetchOne(string $sql, array $params = []): ?array
    {
        $stmt = self::get()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function fetchAll(string $sql, array $params = []): array
    {
        $stmt = self::get()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function execute(string $sql, array $params = []): int
    {
        $stmt = self::get()->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    public static function insert(string $sql, array $params = []): int
    {
        $stmt = self::get()->prepare($sql);
        $stmt->execute($params);
        return (int) self::get()->lastInsertId();
    }

    /**
     * Atomically allocates the next sequential document number for a business & fiscal year.
     */
    public static function nextSequence(int $businessId, string $documentType, string $fiscalYear, string $prefix): string
    {
        $pdo = self::get();
        $stmt = $pdo->prepare(
            'SELECT id, next_number FROM financial_sequences
             WHERE business_id = ? AND document_type = ? AND fiscal_year = ?
             FOR UPDATE'
        );
        $stmt->execute([$businessId, $documentType, $fiscalYear]);
        $row = $stmt->fetch();

        if (!$row) {
            $pdo->prepare(
                'INSERT INTO financial_sequences (business_id, document_type, fiscal_year, next_number)
                 VALUES (?, ?, ?, 2)'
            )->execute([$businessId, $documentType, $fiscalYear]);
            $num = 1;
        } else {
            $num = (int) $row['next_number'];
            $pdo->prepare('UPDATE financial_sequences SET next_number = next_number + 1 WHERE id = ?')
                ->execute([$row['id']]);
        }

        $shortFy = substr($fiscalYear, -5); // e.g. "83/84"
        return sprintf('%s-%s-%04d', $prefix, $shortFy, $num);
    }
}
