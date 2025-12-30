<?php
require_once '../../config/config.php';
require_once '../../lib/functions.php';

// 必须登录才能报名
if (!isLoggedIn()) {
    jsonResponse([], 401, '请先登录');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse([], 405, '方法不允许');
}

$data = json_decode(file_get_contents('php://input'), true);
checkRequiredFields(['activity_id'], $data);

$userId = $_SESSION['user_id'];
$activityId = intval($data['activity_id']);
$notes = $data['notes'] ?? '';

try {
    $pdo = getDBConnection();
    $pdo->beginTransaction();
    
    // 1. 检查活动是否存在且可报名
    $stmt = $pdo->prepare("
        SELECT id, title, max_participants, current_participants, status, start_time 
        FROM activities 
        WHERE id = ? AND status = 'active'
        FOR UPDATE
    ");
    $stmt->execute([$activityId]);
    $activity = $stmt->fetch();
    
    if (!$activity) {
        $pdo->rollBack();
        jsonResponse([], 404, '活动不存在或已结束');
    }
    
    // 检查活动是否已经开始
    if (strtotime($activity['start_time']) <= time()) {
        $pdo->rollBack();
        jsonResponse([], 400, '活动已经开始，无法报名');
    }
    
    // 检查人数限制
    if ($activity['max_participants'] > 0 && 
        $activity['current_participants'] >= $activity['max_participants']) {
        $pdo->rollBack();
        jsonResponse([], 400, '报名人数已满');
    }
    
    // 2. 检查是否已报名
    $stmt = $pdo->prepare("SELECT id FROM registrations WHERE user_id = ? AND activity_id = ?");
    $stmt->execute([$userId, $activityId]);
    if ($stmt->fetch()) {
        $pdo->rollBack();
        jsonResponse([], 409, '您已经报名该活动');
    }
    
    // 3. 创建报名记录
    $stmt = $pdo->prepare("
        INSERT INTO registrations (user_id, activity_id, notes) 
        VALUES (?, ?, ?)
    ");
    $stmt->execute([$userId, $activityId, $notes]);
    $registrationId = $pdo->lastInsertId();
    
    // 4. 更新活动报名人数
    $stmt = $pdo->prepare("
        UPDATE activities 
        SET current_participants = current_participants + 1 
        WHERE id = ?
    ");
    $stmt->execute([$activityId]);
    
    $pdo->commit();
    
    // 返回报名成功信息
    jsonResponse([
        'registration_id' => $registrationId,
        'activity_title' => $activity['title'],
        'registration_time' => date('Y-m-d H:i:s')
    ], 201, '报名成功');
    
} catch (PDOException $e) {
    $pdo->rollBack();
    jsonResponse([], 500, '报名失败: ' . $e->getMessage());
}
?>