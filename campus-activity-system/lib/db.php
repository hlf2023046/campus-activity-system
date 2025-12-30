<?php
class Database {
    private static $instance = null;
    private $connection;
    
    private function __construct() {
        $config = require __DIR__ . '/../config/config.php';
        $dbConfig = $config['database'];
        
        try {
            $dsn = "mysql:host={$dbConfig['host']};port={$dbConfig['port']};dbname={$dbConfig['database']};charset={$dbConfig['charset']}";
            $this->connection = new PDO($dsn, $dbConfig['username'], $dbConfig['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            die("数据库连接失败: " . $e->getMessage());
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->connection;
    }
    
    // 查询方法（修复版）
    public function query($sql, $params = []) {
        try {
            $stmt = $this->connection->prepare($sql);
            
            // 处理参数绑定
            foreach ($params as $key => $value) {
                if (is_int($key)) {
                    // 位置参数：索引从1开始
                    $stmt->bindValue($key + 1, $value);
                } else {
                    // 命名参数
                    $stmt->bindValue(':' . $key, $value);
                }
            }
            
            $stmt->execute();
            return $stmt;
        } catch (PDOException $e) {
            throw new Exception("SQL执行失败: " . $e->getMessage() . " SQL: " . $sql);
        }
    }
    
    public function fetch($sql, $params = []) {
        return $this->query($sql, $params)->fetch();
    }
    
    public function fetchAll($sql, $params = []) {
        return $this->query($sql, $params)->fetchAll();
    }
    
    // 插入方法（修复版）
    public function insert($table, $data) {
        $keys = array_keys($data);
        $fields = implode(', ', $keys);
        $placeholders = ':' . implode(', :', $keys);
        
        $sql = "INSERT INTO $table ($fields) VALUES ($placeholders)";
        $this->query($sql, $data);
        
        return $this->connection->lastInsertId();
    }
    
    // 更新方法（修复版）
    public function update($table, $data, $where, $whereParams = []) {
        $setParts = [];
        $params = [];
        
        // 构建SET子句，使用命名参数
        foreach ($data as $key => $value) {
            $paramName = 'set_' . $key;
            $setParts[] = "$key = :$paramName";
            $params[$paramName] = $value;
        }
        $setClause = implode(', ', $setParts);
        
        // 处理WHERE子句（支持 ? 占位符）
        $whereClause = $where;
        
        // 如果WHERE子句中有 ?，将其替换为命名参数
        $questionCount = substr_count($where, '?');
        if ($questionCount > 0) {
            $whereParts = explode('?', $where);
            $newWhere = '';
            
            for ($i = 0; $i < $questionCount; $i++) {
                $paramName = 'where_' . $i;
                $newWhere .= $whereParts[$i] . ':' . $paramName;
                $params[$paramName] = $whereParams[$i];
            }
            $newWhere .= $whereParts[$questionCount];
            $whereClause = $newWhere;
        }
        
        $sql = "UPDATE $table SET $setClause WHERE $whereClause";
        return $this->query($sql, $params)->rowCount();
    }
    
    public function delete($table, $where, $params = []) {
        // 处理 ? 占位符
        $whereClause = $where;
        $queryParams = [];
        
        $questionCount = substr_count($where, '?');
        if ($questionCount > 0) {
            $whereParts = explode('?', $where);
            $newWhere = '';
            
            for ($i = 0; $i < $questionCount; $i++) {
                $paramName = 'where_' . $i;
                $newWhere .= $whereParts[$i] . ':' . $paramName;
                $queryParams[$paramName] = $params[$i];
            }
            $newWhere .= $whereParts[$questionCount];
            $whereClause = $newWhere;
        }
        
        $sql = "DELETE FROM $table WHERE $whereClause";
        return $this->query($sql, $queryParams)->rowCount();
    }
    
    public function beginTransaction() {
        return $this->connection->beginTransaction();
    }
    
    public function commit() {
        return $this->connection->commit();
    }
    
    public function rollBack() {
        return $this->connection->rollBack();
    }
}
?>