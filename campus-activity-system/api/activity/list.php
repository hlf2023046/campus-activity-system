<?php
require_once __DIR__ . '/../../lib/db.php';
require_once __DIR__ . '/../../lib/utils.php';

header('Content-Type: application/json');

try {
    $db = Database::getInstance();
    
    // 获取分页参数
    $params = getPaginationParams();
    $page = $params['page'];
    $perPage = $params['perPage'];
    $offset = $params['offset'];
    
    // 构建查询条件
    $where = [];
    $queryParams = [];
    
    // 分类筛选
    if (isset($_GET['category_id']) && is_numeric($_GET['category_id'])) {
        $where[] = 'category_id = ?';
        $queryParams[] = $_GET['category_id'];
    }
    
    // 学院筛选
    if (!empty($_GET['college'])) {
        $where[] = 'college = ?';
        $queryParams[] = $_GET['college'];
    }
    
    // 状态筛选
    if (isset($_GET['status'])) {
        $where[] = 'status = ?';
        $queryParams[] = $_GET['status'];
    } else {
        // 默认只显示报名中和进行中的活动
        $where[] = 'status IN (1, 2)';
    }
    
    // 搜索关键词
    if (!empty($_GET['keyword'])) {
        $where[] = '(title LIKE ? OR description LIKE ?)';
        $keyword = '%' . $_GET['keyword'] . '%';
        $queryParams[] = $keyword;
        $queryParams[] = $keyword;
    }
    
    $whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    
    // 获取总记录数
    $countSql = "SELECT COUNT(*) as total FROM activities $whereClause";
    $totalResult = $db->fetch($countSql, $queryParams);
    $total = $totalResult['total'];
    
    // 获取活动列表
    $sql = "SELECT 
                a.*, 
                c.name as category_name,
                (a.capacity - a.registered) as remaining,
                CASE 
                    WHEN a.status = 1 THEN '报名中'
                    WHEN a.status = 2 THEN '进行中'
                    WHEN a.status = 3 THEN '已结束'
                    ELSE '已取消'
                END as status_text
            FROM activities a
            LEFT JOIN categories c ON a.category_id = c.id
            $whereClause
            ORDER BY a.registration_start DESC, a.id DESC
            LIMIT ? OFFSET ?";
    
    $queryParams[] = $perPage;
    $queryParams[] = $offset;
    
    $activities = $db->fetchAll($sql, $queryParams);
    
    // 格式化响应数据
    $response = [
        'success' => true,
        'data' => [
            'activities' => $activities,
            'pagination' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => ceil($total / $perPage)
            ]
        ]
    ];
    
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => '服务器错误: ' . $e->getMessage()
    ]);
}
?>