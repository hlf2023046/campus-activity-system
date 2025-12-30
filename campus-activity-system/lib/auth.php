<?php
class Auth {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    // 用户登录
    public function login($studentId, $password) {
        // 防止暴力破解：检查登录失败次数
        $failKey = 'login_fail:' . md5($studentId . $_SERVER['REMOTE_ADDR']);
        $failCount = $this->getCache($failKey) ?: 0;
        
        if ($failCount >= 5) {
            return ['success' => false, 'message' => '登录失败次数过多，请10分钟后再试'];
        }
        
        $user = $this->db->fetch(
            "SELECT * FROM users WHERE student_id = ? AND status = 1",
            [$studentId]
        );
        
        if (!$user || !password_verify($password, $user['password'])) {
            // 记录失败次数
            $this->setCache($failKey, $failCount + 1, 600); // 10分钟
            return ['success' => false, 'message' => '学号或密码错误'];
        }
        
        // 清除失败记录
        $this->deleteCache($failKey);
        
        // 更新登录信息
        $this->updateLoginInfo($user['id']);
        
        // 设置会话
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['student_id'] = $user['student_id'];
        $_SESSION['name'] = $user['name'];
        $_SESSION['college'] = $user['college'];
        $_SESSION['login_time'] = time();
        
        // 记录登录日志
        $this->logLogin($user['id']);
        
        return ['success' => true, 'user' => $user];
    }
    
    // 用户注册
    public function register($data) {
        // 验证学号是否已存在
        $exists = $this->db->fetch(
            "SELECT id FROM users WHERE student_id = ?",
            [$data['student_id']]
        );
        
        if ($exists) {
            return ['success' => false, 'message' => '该学号已注册'];
        }
        
        // 密码加密
        $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        
        try {
            $userId = $this->db->insert('users', $data);
            return ['success' => true, 'user_id' => $userId];
        } catch (Exception $e) {
            return ['success' => false, 'message' => '注册失败: ' . $e->getMessage()];
        }
    }
    
    // 检查是否登录
    public function isLoggedIn() {
        return isset($_SESSION['user_id']) && isset($_SESSION['login_time']);
    }
    
    // 获取当前用户
    public function getCurrentUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        return [
            'id' => $_SESSION['user_id'],
            'student_id' => $_SESSION['student_id'],
            'name' => $_SESSION['name'],
            'college' => $_SESSION['college']
        ];
    }
    
    // 登出
    public function logout() {
        session_destroy();
        return true;
    }
    
    private function updateLoginInfo($userId) {
        $this->db->update('users', [
            'last_login_at' => date('Y-m-d H:i:s'),
            'last_login_ip' => $_SERVER['REMOTE_ADDR']
        ], 'id = ?', [$userId]);
    }
    
    private function logLogin($userId) {
        $this->db->insert('login_logs', [
            'user_id' => $userId,
            'ip_address' => $_SERVER['REMOTE_ADDR'],
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'login_time' => date('Y-m-d H:i:s')
        ]);
    }
    
    // 简单的缓存方法（实际项目应该用Redis）
    private function getCache($key) {
        $cacheFile = __DIR__ . "/../storage/cache/" . md5($key);
        if (file_exists($cacheFile) && time() - filemtime($cacheFile) < 600) {
            return unserialize(file_get_contents($cacheFile));
        }
        return null;
    }
    
    private function setCache($key, $value, $ttl = 600) {
        $cacheDir = __DIR__ . "/../storage/cache/";
        if (!is_dir($cacheDir)) {
            mkdir($cacheDir, 0755, true);
        }
        file_put_contents($cacheDir . md5($key), serialize($value));
    }
    
    private function deleteCache($key) {
        $cacheFile = __DIR__ . "/../storage/cache/" . md5($key);
        if (file_exists($cacheFile)) {
            unlink($cacheFile);
        }
    }
}
?>