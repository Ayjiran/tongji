<?php
/**
 * 数据库封装 - 基于 PDO
 */

class HYS_DB {
    private static $instance = null;
    private $pdo;

    private function __construct() {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        try {
            $this->pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            die("数据库连接失败：" . $e->getMessage());
        }
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getPDO() {
        return $this->pdo;
    }

    public function query($sql, $params = []) {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public function fetchAll($sql, $params = []) {
        return $this->query($sql, $params)->fetchAll();
    }

    public function fetchRow($sql, $params = []) {
        return $this->query($sql, $params)->fetch();
    }

    public function fetchVar($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetchColumn();
    }

    public function insert($table, $data) {
        $rawCols = array_keys($data);
        $cols = array_map(fn($c) => "`$c`", $rawCols);
        $placeholders = array_map(fn($c) => ":$c", $rawCols);
        $sql = "INSERT INTO `$table` (" . implode(',', $cols) . ") VALUES (" . implode(',', $placeholders) . ")";
        $this->query($sql, $data);
        return $this->pdo->lastInsertId();
    }

    public function update($table, $data, $where) {
        $set = [];
        foreach (array_keys($data) as $col) {
            $set[] = "`$col` = :$col";
        }
        $whereClause = [];
        foreach (array_keys($where) as $col) {
            $whereClause[] = "`$col` = :w_$col";
        }
        $sql = "UPDATE `$table` SET " . implode(',', $set) . " WHERE " . implode(' AND ', $whereClause);
        $params = $data;
        foreach ($where as $k => $v) {
            $params["w_$k"] = $v;
        }
        return $this->query($sql, $params)->rowCount();
    }

    public function delete($table, $where) {
        $whereClause = [];
        foreach (array_keys($where) as $col) {
            $whereClause[] = "`$col` = :$col";
        }
        $sql = "DELETE FROM `$table` WHERE " . implode(' AND ', $whereClause);
        return $this->query($sql, $where)->rowCount();
    }
}
