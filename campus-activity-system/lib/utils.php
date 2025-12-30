<?php
// JSON响应
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

// 获取分页参数
function getPaginationParams($defaultPerPage = 10) {
    $page = max(1, intval($_GET['page'] ?? 1));
    $perPage = min(100, max(1, intval($_GET['per_page'] ?? $defaultPerPage)));
    $offset = ($page - 1) * $perPage;
    
    return compact('page', 'perPage', 'offset');
}

// 生成验证码
function generateCaptcha($length = 4) {
    $chars = '23456789ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz';
    $code = '';
    for ($i = 0; $i < $length; $i++) {
        $code .= $chars[rand(0, strlen($chars) - 1)];
    }
    $_SESSION['captcha'] = strtolower($code);
    return $code;
}

// 验证验证码
function verifyCaptcha($input) {
    if (empty($_SESSION['captcha'])) {
        return false;
    }
    $result = strtolower(trim($input)) === $_SESSION['captcha'];
    unset($_SESSION['captcha']);
    return $result;
}

// 生成活动分表名（按学院分表示例）
function getActivityTableName($college) {
    $hash = crc32($college) % 10; // 分成10张表
    return "activities_{$hash}";
}

// 限流检查
function checkRateLimit($key, $limit, $period) {
    $redisKey = "rate_limit:{$key}:" . floor(time() / $period);
    $current = $this->getRedis()->incr($redisKey);
    
    if ($current == 1) {
        $this->getRedis()->expire($redisKey, $period);
    }
    
    return $current <= $limit;
}

// 防止XSS攻击
function escapeHtml($string) {
    return htmlspecialchars($string, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

// 生成订单号
function generateOrderNo() {
    return date('YmdHis') . str_pad(mt_rand(1, 99999), 5, '0', STR_PAD_LEFT);
}

// 获取客户端IP
function getClientIP() {
    $ip = $_SERVER['REMOTE_ADDR'];
    
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
    }
    
    return $ip;
}
?>