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
        SELECT r.*, a.status as activity_status 
        FROM registrations r
        JOIN activities a ON r.activity_id = a.id
        WHERE r.id = ? AND r.user_id = ?
    ", [$registrationId, $userId]);
    
    if (!$registration) {
        echo json_encode(['success' => false, 'message' => '报名记录不存在']);
        exit;
    }
    
    // 检查活动是否正在进行中
    if ($registration['activity_status'] != 2) {
        echo json_encode(['success' => false, 'message' => '只有进行中的活动才能确认参加']);
        exit;
    }
    
    // 更新报名状态为已参加
    $db->update('registrations', [
        'status' => 3, // 已参加
        'updated_at' => date('Y-m-d H:i:s')
    ], 'id = ?', [$registrationId]);
    
    echo json_encode(['success' => true, 'message' => '确认参加成功']);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => '服务器错误: ' . $e->getMessage()]);
}
?>