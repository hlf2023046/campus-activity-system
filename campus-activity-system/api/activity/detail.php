<?php
require_once __DIR__ . '/../../lib/db.php';
require_once __DIR__ . '/../../lib/utils.php';

header('Content-Type: application/json');

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => '活动ID不能为空']);
    exit;
}

try {
    $db = Database::getInstance();
    $activityId = intval($_GET['id']);
    
    // 更新浏览次数（使用Redis优化）
    $viewKey = "activity_views:{$activityId}";
    // 这里应该使用Redis的incr，这里简化为数据库更新
    $db->query(
        "UPDATE activities SET views = views + 1 WHERE id = ?",
        [$activityId]
    );
    
    // 获取活动详情
    $sql = "SELECT 
                a.*, 
                c.name as category_name,
                u.name as creator_name,
                (a.capacity - a.registered) as remaining,
                CASE 
                    WHEN a.status = 1 THEN '报名中'
                    WHEN a.status = 2 THEN '进行中'
                    WHEN a.status = 3 THEN '已结束'
                    ELSE '已取消'
                END as status_text
            FROM activities a
            LEFT JOIN categories c ON a.category_id = c.id
            LEFT JOIN users u ON a.created_by = u.id
            WHERE a.id = ?";
    
    $activity = $db->fetch($sql, [$activityId]);
    
    if (!$activity) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => '活动不存在']);
        exit;
    }
    
    // 检查用户是否已报名
    $isRegistered = false;
    if (isset($_SESSION['user_id'])) {
        $checkSql = "SELECT id FROM registrations WHERE activity_id = ? AND user_id = ?";
        $registration = $db->fetch($checkSql, [$activityId, $_SESSION['user_id']]);
        $isRegistered = !empty($registration);
    }
    
    $activity['is_registered'] = $isRegistered;
    
    echo json_encode([
        'success' => true,
        'data' => $activity
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => '服务器错误: ' . $e->getMessage()
    ]);
}
?>