<?php
namespace SmartPOS\Core;

use PDO;
use PDOStatement;

final class Database
{
    private static ?self $instance = null;
    private PDO $pdo;

    private function __construct()
    {
        $config = app_config();
        if (empty($config['installed'])) {
            throw new \RuntimeException('Smart POS is not installed.');
        }
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $config['db_host'] ?? 'localhost',
            $config['db_port'] ?? '3306',
            $config['db_name'] ?? 'smart_pos'
        );
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 8,
        ];
        if (defined('PDO::MYSQL_ATTR_INIT_COMMAND')) {
            $options[PDO::MYSQL_ATTR_INIT_COMMAND] = 'SET NAMES utf8mb4';
        }
        $this->pdo = new PDO($dsn, $config['db_user'] ?? 'root', $config['db_pass'] ?? '', $options);
    }

    public static function instance(): self
    {
        return self::$instance ??= new self();
    }

    public function pdo(): PDO { return $this->pdo; }
    public function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }
    public function row(string $sql, array $params = []): ?array
    {
        $row = $this->query($sql, $params)->fetch();
        return $row ?: null;
    }
    public function rows(string $sql, array $params = []): array { return $this->query($sql, $params)->fetchAll(); }
    public function value(string $sql, array $params = []) { return $this->query($sql, $params)->fetchColumn(); }
    public function insert(string $table, array $data): int
    {
        $cols = array_keys($data);
        $sql = 'INSERT INTO `' . $table . '` (`' . implode('`,`', $cols) . '`) VALUES (:' . implode(',:', $cols) . ')';
        $this->query($sql, $data);
        return (int)$this->pdo->lastInsertId();
    }
    public function update(string $table, array $data, string $where, array $whereParams = []): int
    {
        $parts = [];
        foreach (array_keys($data) as $col) $parts[] = "`{$col}` = :set_{$col}";
        $params = $whereParams;
        foreach ($data as $k => $v) $params['set_' . $k] = $v;
        return $this->query('UPDATE `' . $table . '` SET ' . implode(',', $parts) . ' WHERE ' . $where, $params)->rowCount();
    }
    public function begin(): void { $this->pdo->beginTransaction(); }
    public function commit(): void { $this->pdo->commit(); }
    public function rollback(): void { if ($this->pdo->inTransaction()) $this->pdo->rollBack(); }
}
