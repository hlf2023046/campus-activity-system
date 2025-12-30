<?php
require_once '../../config/config.php';
require_once '../../lib/functions.php';

if (!isLoggedIn()) {
    jsonResponse([], 401, '请先登录');
}

$userId = $_SESSION['user_id'];
$status = $_GET['status'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = intval($_GET['limit'] ?? 10);
$offset = ($page - 1) * $limit;

try {
    $pdo = getDBConnection();
    
    // 构建查询条件
    $where = ["r.user_id = ?"];
    $params = [$userId];
    
    if ($status) {
        $where[] = "r.status = ?";
        $params[] = $status;
    }
    
    $whereClause = "WHERE " . implode(" AND ", $where);
    
    // 获取报名记录
    $sql = "
        SELECT r.*, a.title, a.category, a.start_time, a.end_time, a.location 
        FROM registrations r 
        JOIN activities a ON r.activity_id = a.id 
        $whereClause 
        ORDER BY r.registration_time DESC 
        LIMIT ? OFFSET ?
    ";
    $params[] = $limit;
    $params[] = $offset;
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $registrations = $stmt->fetchAll();
    
    // 获取总数
    $countSql = "SELECT COUNT(*) as total FROM registrations r $whereClause";
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute(array_slice($params, 0, count($params) - 2));
    $total = $countStmt->fetch()['total'];
    
    jsonResponse([
        'registrations' => $registrations,
        'pagination' => [
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'pages' => ceil($total / $limit)
        ]
    ]);
    
} catch (PDOException $e) {
    jsonResponse([], 500, '获取报名记录失败');
}
?>