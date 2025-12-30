<?php
echo "<h2>修复校园活动报名系统问题</h2>";

require_once 'config/database.php';

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
    
    // 1. 添加缺失的字段
    echo "<h3>1. 修复users表结构...</h3>";
    
    $sql = "SHOW COLUMNS FROM users LIKE 'last_login_at'";
    $result = $pdo->query($sql);
    
    if ($result->rowCount() == 0) {
        // 添加字段
        $pdo->exec("ALTER TABLE users 
                   ADD COLUMN last_login_at TIMESTAMP NULL AFTER updated_at,
                   ADD COLUMN last_login_ip VARCHAR(45) NULL AFTER last_login_at");
        echo "<p style='color:green'>✅ 添加了last_login_at和last_login_ip字段</p>";
    } else {
        echo "<p style='color:blue'>ℹ 字段已存在</p>";
    }
    
    // 2. 修复auth.php文件
    echo "<h3>2. 修复auth.php文件...</h3>";
    
    $authFile = __DIR__ . '/lib/auth.php';
    if (file_exists($authFile)) {
        $content = file_get_contents($authFile);
        
        // 修复updateLoginInfo方法
        $oldMethod = 'private function updateLoginInfo\(\\$userId\) \{
        \\$this->db->update\(\'users\', \[
            \'last_login_at\' => date\(\'Y-m-d H:i:s\'\),
            \'last_login_ip\' => \\$_SERVER\[\'REMOTE_ADDR\'\]\]
        , \'id = \\?\', \[\\$userId\]\);
    \}';
        
        $newMethod = 'private function updateLoginInfo($userId) {
        try {
            $this->db->update(\'users\', [
                \'last_login_at\' => date(\'Y-m-d H:i:s\'),
                \'last_login_ip\' => $_SERVER[\'REMOTE_ADDR\']
            ], \'id = ?\', [$userId]);
        } catch (Exception $e) {
            // 如果字段不存在，使用updated_at字段
            $this->db->update(\'users\', [
                \'updated_at\' => date(\'Y-m-d H:i:s\')
            ], \'id = ?\', [$userId]);
        }
    }';
        
        if (preg_match('/' . $oldMethod . '/s', $content)) {
            $content = preg_replace('/' . $oldMethod . '/s', $newMethod, $content);
            file_put_contents($authFile, $content);
            echo "<p style='color:green'>✅ 修复了auth.php中的updateLoginInfo方法</p>";
        } else {
            echo "<p style='color:blue'>ℹ auth.php似乎已经修复过</p>";
        }
    } else {
        echo "<p style='color:orange'>⚠ auth.php文件不存在</p>";
    }
    
    // 3. 创建缺失的表
    echo "<h3>3. 检查并创建缺失的表...</h3>";
    
    $tables = [
        'login_logs' => "CREATE TABLE IF NOT EXISTS login_logs (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT NOT NULL,
            ip_address VARCHAR(45),
            user_agent TEXT,
            login_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_user_id (user_id),
            INDEX idx_login_time (login_time)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        
        'registration_logs' => "CREATE TABLE IF NOT EXISTS registration_logs (
            id INT PRIMARY KEY AUTO_INCREMENT,
            registration_id BIGINT NOT NULL,
            activity_id INT NOT NULL,
            user_id INT NOT NULL,
            action VARCHAR(50),
            details TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_registration_id (registration_id),
            INDEX idx_activity_id (activity_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    ];
    
    foreach ($tables as $tableName => $createSql) {
        $check = $pdo->query("SHOW TABLES LIKE '$tableName'");
        if ($check->rowCount() == 0) {
            $pdo->exec($createSql);
            echo "<p style='color:green'>✅ 创建了 {$tableName} 表</p>";
        } else {
            echo "<p style='color:blue'>ℹ {$tableName} 表已存在</p>";
        }
    }
    
    // 4. 添加测试用户（如果不存在）
    echo "<h3>4. 添加测试用户...</h3>";
    
    $testUsers = [
        ['student_id' => 'admin', 'name' => '管理员', 'college' => '计算机学院', 'password' => password_hash('123456', PASSWORD_DEFAULT)],
        ['student_id' => '20230001', 'name' => '张三', 'college' => '计算机学院', 'password' => password_hash('123456', PASSWORD_DEFAULT)],
        ['student_id' => '20230002', 'name' => '李四', 'college' => '电子信息学院', 'password' => password_hash('123456', PASSWORD_DEFAULT)]
    ];
    
    foreach ($testUsers as $user) {
        $check = $pdo->prepare("SELECT id FROM users WHERE student_id = ?");
        $check->execute([$user['student_id']]);
        
        if ($check->rowCount() == 0) {
            $stmt = $pdo->prepare("INSERT INTO users (student_id, name, college, password, status) VALUES (?, ?, ?, ?, 1)");
            $stmt->execute([$user['student_id'], $user['name'], $user['college'], $user['password']]);
            echo "<p style='color:green'>✅ 添加用户: {$user['name']} ({$user['student_id']})</p>";
        } else {
            echo "<p style='color:blue'>ℹ 用户已存在: {$user['student_id']}</p>";
        }
    }
    
    echo "<h2 style='color:green'>✅ 修复完成！</h2>";
    echo "<p><a href='login.php'>前往登录页面</a> | <a href='register.php'>前往注册页面</a></p>";
    
} catch (PDOException $e) {
    echo "<h2 style='color:red'>❌ 修复失败</h2>";
    echo "<p>错误信息: " . $e->getMessage() . "</p>";
    echo "<p>请检查数据库配置。</p>";
}
?>