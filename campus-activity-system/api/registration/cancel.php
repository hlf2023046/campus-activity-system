<?php
require_once '../../config/config.php';
require_once '../../lib/functions.php';

if (!isLoggedIn()) {
    jsonResponse([], 401, '请先登录');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse([], 405, '方法不允许');
}

$data = json_decode(file_get_contents('php://input'), true);
checkRequiredFields(['registration_id'], $data);

$userId = $_SESSION['user_id'];
$registrationId = intval($data['registration_id']);

try {
    $pdo = getDBConnection();
    $pdo->beginTransaction();
    
    // 1. 获取报名记录和活动信息
    $stmt = $pdo->prepare("
        SELECT r.id, r.activity_id, r.status, a.start_time, a.title 
        FROM registrations r 
        JOIN activities a ON r.activity_id = a.id 
        WHERE r.id = ? AND r.user_id = ?
        FOR UPDATE
    ");
    $stmt->execute([$registrationId, $userId]);
    $registration = $stmt->fetch();
    
    if (!$registration) {
        $pdo->rollBack();
        jsonResponse([], 404, '报名记录不存在');
    }
    
    if ($registration['status'] !== 'pending') {
        $pdo->rollBack();
        jsonResponse([], 400, '当前状态无法取消报名');
    }
    
    // 检查活动是否已经开始
    if (strtotime($registration['start_time']) <= time()) {
        $pdo->rollBack();
        jsonResponse([], 400, '活动已经开始，无法取消报名');
    }
    
    // 2. 更新报名状态为取消
    $stmt = $pdo->prepare("UPDATE registrations SET status = 'cancelled' WHERE id = ?");
    $stmt->execute([$registrationId]);
    
    // 3. 更新活动报名人数
    $stmt = $pdo->prepare("
        UPDATE activities 
        SET current_participants = GREATEST(0, current_participants - 1) 
        WHERE id = ?
    ");
    $stmt->execute([$registration['activity_id']]);
    
    $pdo->commit();
    
    jsonResponse([], 200, '取消报名成功');
    
} catch (PDOException $e) {
    $pdo->rollBack();
    jsonResponse([], 500, '取消失败: ' . $e->getMessage());
}
?>