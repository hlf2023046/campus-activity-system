<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../lib/db.php';

header('Content-Type: application/json');

session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => '未登录']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['registration_id'])) {
    echo json_encode(['success' => false, 'message' => '参数错误']);
    exit;
}

try {
    $db = Database::getInstance();
    $registrationId = intval($data['registration_id']);
    $userId = $_SESSION['user_id'];
    
    // 检查报名记录是否存在且属于当前用户
    $registration = $db->fetch("
        SELECT r.*, a.activity_date, a.activity_time 
        FROM registrations r
        JOIN activities a ON r.activity_id = a.id
        WHERE r.id = ? AND r.user_id = ?
    ", [$registrationId, $userId]);
    
    if (!$registration) {
        echo json_encode(['success' => false, 'message' => '报名记录不存在']);
        exit;
    }
    
    // 检查活动是否已开始
    $activityDateTime = $registration['activity_date'] . ' ' . $registration['activity_time'];
    $activityTime = strtotime($activityDateTime);
    $currentTime = time();
    
    if ($currentTime >= $activityTime) {
        echo json_encode(['success' => false, 'message' => '活动已开始，不能取消报名']);
        exit;
    }
    
    // 检查是否在截止时间前（活动开始前24小时）
    if ($currentTime >= ($activityTime - 24 * 3600)) {
        echo json_encode(['success' => false, 'message' => '活动开始前24小时内不能取消报名']);
        exit;
    }
    
    // 开始事务
    $db->beginTransaction();
    
    // 更新报名状态为已取消
    $db->update('registrations', [
        'status' => 2, // 已取消
        'updated_at' => date('Y-m-d H:i:s')
    ], 'id = ?', [$registrationId]);
    
    // 减少活动报名人数
    $db->query("
        UPDATE activities 
        SET registered = registered - 1 
        WHERE id = ?
    ", [$registration['activity_id']]);
    
    $db->commit();
    
    echo json_encode(['success' => true, 'message' => '取消报名成功']);
    
} catch (Exception $e) {
    if (isset($db)) {
        $db->rollBack();
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => '服务器错误: ' . $e->getMessage()]);
}
?>