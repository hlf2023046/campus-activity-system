<?php
require_once __DIR__ . '/../../lib/db.php';
require_once __DIR__ . '/../../lib/utils.php';
require_once __DIR__ . '/../../lib/auth.php';

header('Content-Type: application/json');

// 验证登录
session_start();
$auth = new Auth();
if (!$auth->isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => '请先登录']);
    exit;
}

// 验证请求方法
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => '方法不允许']);
    exit;
}

// 获取请求数据
$data = json_decode(file_get_contents('php://input'), true);
if (!$data || !isset($data['activity_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => '参数错误']);
    exit;
}

try {
    $db = Database::getInstance();
    $activityId = intval($data['activity_id']);
    $userId = $_SESSION['user_id'];
    $studentId = $_SESSION['student_id'];
    
    // 限流检查：防止频繁请求
    $rateLimitKey = "registration_limit:{$userId}:" . date('YmdH');
    $rateLimitCount = $db->fetch(
        "SELECT COUNT(*) as count FROM registrations 
         WHERE user_id = ? AND registered_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)",
        [$userId]
    )['count'];
    
    if ($rateLimitCount >= 10) {
        http_response_code(429);
        echo json_encode(['success' => false, 'message' => '操作过于频繁，请稍后再试']);
        exit;
    }
    
    // 检查验证码
    if (!verifyCaptcha($data['captcha'] ?? '')) {
        echo json_encode(['success' => false, 'message' => '验证码错误']);
        exit;
    }
    
    // 开始事务
    $db->beginTransaction();
    
    // 获取活动信息（使用行锁防止超卖）
    $activity = $db->fetch(
        "SELECT * FROM activities WHERE id = ? FOR UPDATE",
        [$activityId]
    );
    
    if (!$activity) {
        $db->rollBack();
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => '活动不存在']);
        exit;
    }
    
    // 检查活动状态
    if ($activity['status'] != 1) { // 1=报名中
        $db->rollBack();
        echo json_encode(['success' => false, 'message' => '活动当前不可报名']);
        exit;
    }
    
    // 检查报名时间
    $now = time();
    $registrationStart = strtotime($activity['registration_start']);
    $registrationEnd = strtotime($activity['registration_end']);
    
    if ($now < $registrationStart || $now > $registrationEnd) {
        $db->rollBack();
        echo json_encode(['success' => false, 'message' => '不在报名时间内']);
        exit;
    }
    
    // 检查剩余名额
    if ($activity['registered'] >= $activity['capacity']) {
        $db->rollBack();
        echo json_encode(['success' => false, 'message' => '报名名额已满']);
        exit;
    }
    
    // 检查是否已报名
    $existing = $db->fetch(
        "SELECT id FROM registrations WHERE activity_id = ? AND user_id = ?",
        [$activityId, $userId]
    );
    
    if ($existing) {
        $db->rollBack();
        echo json_encode(['success' => false, 'message' => '您已报名此活动']);
        exit;
    }
    
    // 检查每日报名限制
    $todayCount = $db->fetch(
        "SELECT COUNT(*) as count FROM registrations 
         WHERE user_id = ? AND DATE(registered_at) = CURDATE()",
        [$userId]
    )['count'];
    
    if ($todayCount >= 5) { // 每天最多报5个活动
        $db->rollBack();
        echo json_encode(['success' => false, 'message' => '今日报名次数已达上限']);
        exit;
    }
    
    // 创建报名记录
    $registrationData = [
        'activity_id' => $activityId,
        'user_id' => $userId,
        'student_id' => $studentId,
        'name' => $_SESSION['name'],
        'college' => $_SESSION['college'],
        'phone' => $data['phone'] ?? '',
        'email' => $data['email'] ?? '',
        'ip_address' => getClientIP(),
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
        'status' => 1
    ];
    
    $registrationId = $db->insert('registrations', $registrationData);
    
    // 更新活动报名人数
    $db->query(
        "UPDATE activities SET registered = registered + 1 WHERE id = ?",
        [$activityId]
    );
    
    // 提交事务
    $db->commit();
    
    // 记录日志
    $db->insert('registration_logs', [
        'registration_id' => $registrationId,
        'activity_id' => $activityId,
        'user_id' => $userId,
        'action' => 'create',
        'details' => json_encode($registrationData),
        'created_at' => date('Y-m-d H:i:s')
    ]);
    
    // 模拟消息队列处理（实际项目应该用RabbitMQ/Kafka）
    // 这里可以触发异步处理，如发送报名成功邮件/短信
    
    echo json_encode([
        'success' => true,
        'message' => '报名成功',
        'data' => [
            'registration_id' => $registrationId,
            'order_no' => generateOrderNo()
        ]
    ]);
    
} catch (Exception $e) {
    if (isset($db)) {
        $db->rollBack();
    }
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => '报名失败: ' . $e->getMessage()
    ]);
}
?>