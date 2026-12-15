<?php
namespace App\Core;

use PDO;
use PDOStatement;

/** Tầng truy cập dữ liệu mức thấp (PDO). Chỉ Repository được dùng lớp này. */
class Database
{
    private static ?Database $instance = null;
    private PDO $pdo;
    private string $driver;

    private function __construct()
    {
        $c = config('db');
        $this->driver = $c['driver'];
        if ($this->driver === 'sqlite') {
            $this->pdo = new PDO('sqlite:' . $c['sqlite']);
            $this->pdo->exec('PRAGMA foreign_keys = ON');
        } else {
            $dsn = "mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset=utf8mb4";
            $this->pdo = new PDO($dsn, $c['user'], $c['password']);
            $this->pdo->exec("SET time_zone = '+07:00'");
        }
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $this->pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
    }

    public static function get(): Database { return self::$instance ??= new self(); }
    public function driver(): string { return $this->driver; }
    public function pdo(): PDO { return $this->pdo; }

    public function run(string $sql, array $params = []): PDOStatement
    {
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        return $st;
    }
    public function all(string $sql, array $p = []): array { return $this->run($sql, $p)->fetchAll(); }
    public function one(string $sql, array $p = []): ?array { $r = $this->run($sql, $p)->fetch(); return $r === false ? null : $r; }
    public function scalar(string $sql, array $p = []) { $r = $this->run($sql, $p)->fetchColumn(); return $r === false ? null : $r; }
    public function exec(string $sql, array $p = []): int { return $this->run($sql, $p)->rowCount(); }
    public function insert(string $sql, array $p = []): int { $this->run($sql, $p); return (int)$this->pdo->lastInsertId(); }

    /** Thêm "FOR UPDATE" khi chạy MySQL (khóa hàng để chống đặt trùng khung giờ). */
    public function forUpdate(): string { return $this->driver === 'mysql' ? ' FOR UPDATE' : ''; }

    public function transaction(callable $fn)
    {
        $this->pdo->beginTransaction();
        try {
            $r = $fn();
            $this->pdo->commit();
            return $r;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }
}
