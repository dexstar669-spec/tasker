<?php

declare(strict_types=1);

namespace App\Config;

use PDO;
use PDOException;

class Database
{
    private static ?PDO $instance = null;

    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $dbPath = getenv('DB_PATH') ?: __DIR__ . '/../../data/tasks.db';

            // Ensure data directory exists for file-based DB
            if ($dbPath !== ':memory:') {
                $dir = dirname($dbPath);
                if (!is_dir($dir)) {
                    mkdir($dir, 0755, true);
                }
            }

            try {
                self::$instance = new PDO(
                    "sqlite:{$dbPath}",
                    null,
                    null,
                    [
                        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES   => false,
                    ]
                );

                self::$instance->exec('PRAGMA journal_mode=WAL');
                self::$instance->exec('PRAGMA foreign_keys=ON');

                self::createTables(self::$instance);
            } catch (PDOException $e) {
                throw new \RuntimeException('Database connection failed: ' . $e->getMessage());
            }
        }

        return self::$instance;
    }

    public static function resetInstance(): void
    {
        self::$instance = null;
    }

    private static function createTables(PDO $pdo): void
    {
        $pdo->exec('
            CREATE TABLE IF NOT EXISTS tasks (
                id          INTEGER PRIMARY KEY AUTOINCREMENT,
                title       TEXT    NOT NULL,
                description TEXT    DEFAULT \'\',
                due_date    TEXT,
                created_at  TEXT    NOT NULL DEFAULT (datetime(\'now\')),
                status      TEXT    NOT NULL DEFAULT \'pending\' CHECK(status IN (\'pending\', \'completed\')),
                priority    TEXT    NOT NULL DEFAULT \'medium\' CHECK(priority IN (\'low\', \'medium\', \'high\')),
                category    TEXT    DEFAULT \'\'
            )
        ');
    }
}
