<?php
require_once 'config/database.php';
require_once 'lib/db.php';
require_once 'lib/auth.php';

session_start();
$auth = new Auth();

$pageTitle = '活动列表';

// 获取查询参数
$categoryId = isset($_GET['category_id']) ? intval($_GET['category_id']) : 0;
$college = isset($_GET['college']) ? $_GET['college'] : '';
$keyword = isset($_GET['keyword']) ? $_GET['keyword'] : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$perPage = 9;

// 计算偏移量
$offset = ($page - 1) * $perPage;

try {
    $db = Database::getInstance();
    
    // 构建查询条件
    $where = ['a.status IN (1, 2)']; // 只显示报名中和进行中的活动
    $params = [];
    
    if ($categoryId > 0) {
        $where[] = 'a.category_id = ?';
        $params[] = $categoryId;
    }
    
    if (!empty($college)) {
        $where[] = 'a.college = ?';
        $params[] = $college;
    }
    
    if (!empty($keyword)) {
        $where[] = '(a.title LIKE ? OR a.description LIKE ?)';
        $params[] = "%{$keyword}%";
        $params[] = "%{$keyword}%";
    }
    
    $whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    
    // 排序方式
    $orderBy = 'ORDER BY ';
    switch ($sort) {
        case 'hot':
            $orderBy .= 'a.views DESC, a.registered DESC';
            break;
        case 'popular':
            $orderBy .= 'a.registered DESC';
            break;
        case 'deadline':
            $orderBy .= 'a.registration_end ASC';
            break;
        default: // newest
            $orderBy .= 'a.created_at DESC';
    }
    
    // 获取总记录数
    $countSql = "SELECT COUNT(*) as total FROM activities a $whereClause";
    $totalResult = $db->fetch($countSql, $params);
    $total = $totalResult['total'];
    $totalPages = ceil($total / $perPage);
    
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
            $orderBy
            LIMIT ? OFFSET ?";
    
    $params[] = $perPage;
    $params[] = $offset;
    
    $activities = $db->fetchAll($sql, $params);
    
    // 获取所有分类
    $categories = $db->fetchAll("SELECT * FROM categories WHERE status = 1 ORDER BY sort_order");
    
    // 获取学院列表（从现有活动中提取）
    $colleges = $db->fetchAll("SELECT DISTINCT college FROM activities ORDER BY college");
    
} catch (Exception $e) {
    die("数据库错误: " . $e->getMessage());
}

include 'templates/header.php';
?>

<div class="container mt-4">
    <div class="row">
        <!-- 左侧筛选栏 -->
        <div class="col-lg-3">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-filter me-2"></i>筛选条件</h5>
                </div>
                <div class="card-body">
                    <form id="filterForm" method="GET">
                        <!-- 按分类筛选 -->
                        <div class="mb-4">
                            <h6 class="mb-3"><i class="fas fa-th-large me-2"></i>活动分类</h6>
                            <div class="list-group">
                                <a href="activities.php" class="list-group-item list-group-item-action <?php echo $categoryId == 0 ? 'active' : ''; ?>">
                                    全部活动
                                </a>
                                <?php foreach ($categories as $cat): ?>
                                <a href="activities.php?category_id=<?php echo $cat['id']; ?>" 
                                   class="list-group-item list-group-item-action <?php echo $categoryId == $cat['id'] ? 'active' : ''; ?>">
                                    <i class="fas fa-<?php 
                                        $icons = [1=>'chalkboard-teacher',2=>'music',3=>'running',4=>'users',5=>'hands-helping',6=>'briefcase'];
                                        echo $icons[$cat['id']] ?? 'calendar-alt'; 
                                    ?> me-2"></i>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <!-- 按学院筛选 -->
                        <div class="mb-4">
                            <h6 class="mb-3"><i class="fas fa-university me-2"></i>所属学院</h6>
                            <select class="form-select" name="college" onchange="this.form.submit()">
                                <option value="">全部学院</option>
                                <?php foreach ($colleges as $col): ?>
                                <option value="<?php echo htmlspecialchars($col['college']); ?>" 
                                    <?php echo $college == $col['college'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($col['college']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- 排序方式 -->
                        <div class="mb-4">
                            <h6 class="mb-3"><i class="fas fa-sort me-2"></i>排序方式</h6>
                            <select class="form-select" name="sort" onchange="this.form.submit()">
                                <option value="newest" <?php echo $sort == 'newest' ? 'selected' : ''; ?>>最新发布</option>
                                <option value="hot" <?php echo $sort == 'hot' ? 'selected' : ''; ?>>最热活动</option>
                                <option value="popular" <?php echo $sort == 'popular' ? 'selected' : ''; ?>>最多人报名</option>
                                <option value="deadline" <?php echo $sort == 'deadline' ? 'selected' : ''; ?>>即将截止</option>
                            </select>
                        </div>
                        
                        <!-- 搜索框 -->
                        <div class="mb-3">
                            <h6 class="mb-3"><i class="fas fa-search me-2"></i>搜索活动</h6>
                            <div class="input-group">
                                <input type="text" class="form-control" name="keyword" 
                                       value="<?php echo htmlspecialchars($keyword); ?>" 
                                       placeholder="搜索活动名称或描述">
                                <button class="btn btn-primary" type="submit">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </div>
                        
                        <!-- 重置按钮 -->
                        <a href="activities.php" class="btn btn-outline-secondary w-100">
                            <i class="fas fa-redo me-2"></i>重置筛选
                        </a>
                    </form>
                </div>
            </div>
            
            <!-- 热门活动 -->
            <div class="card shadow-sm">
                <div class="card-header bg-info text-white">
                    <h6 class="mb-0"><i class="fas fa-fire me-2"></i>热门活动</h6>
                </div>
                <div class="card-body p-0">
                    <?php
                    $hotActivities = $db->fetchAll("
                        SELECT id, title, registered, views 
                        FROM activities 
                        WHERE status = 1 
                        ORDER BY views DESC 
                        LIMIT 5
                    ");
                    ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($hotActivities as $hot): ?>
                        <li class="list-group-item">
                            <a href="activity.php?id=<?php echo $hot['id']; ?>" class="text-decoration-none">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="text-truncate" style="max-width: 70%;">
                                        <?php echo htmlspecialchars($hot['title']); ?>
                                    </span>
                                    <small class="text-muted">
                                        <i class="fas fa-users"></i> <?php echo $hot['registered']; ?>
                                    </small>
                                </div>
                            </a>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
        
        <!-- 右侧内容区域 -->
        <div class="col-lg-9">
            <!-- 面包屑导航 -->
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php"><i class="fas fa-home"></i> 首页</a></li>
                    <li class="breadcrumb-item active">活动列表</li>
                </ol>
            </nav>
            
            <!-- 活动统计 -->
            <div class="row mb-4">
                <div class="col-md-3 col-6">
                    <div class="card bg-primary text-white">
                        <div class="card-body text-center py-3">
                            <h5 class="mb-1"><?php echo $total; ?></h5>
                            <small>活动总数</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="card bg-success text-white">
                        <div class="card-body text-center py-3">
                            <?php
                            $openCount = $db->fetch("SELECT COUNT(*) as count FROM activities WHERE status = 1")['count'];
                            ?>
                            <h5 class="mb-1"><?php echo $openCount; ?></h5>
                            <small>可报名活动</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="card bg-info text-white">
                        <div class="card-body text-center py-3">
                            <?php
                            $todayCount = $db->fetch("
                                SELECT COUNT(*) as count FROM registrations 
                                WHERE DATE(registered_at) = CURDATE()
                            ")['count'];
                            ?>
                            <h5 class="mb-1"><?php echo $todayCount; ?></h5>
                            <small>今日报名</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="card bg-warning text-white">
                        <div class="card-body text-center py-3">
                            <?php
                            $totalReg = $db->fetch("SELECT COUNT(*) as count FROM registrations")['count'];
                            ?>
                            <h5 class="mb-1"><?php echo $totalReg; ?></h5>
                            <small>总报名人数</small>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- 活动列表 -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h4><i class="fas fa-calendar-week me-2"></i>活动列表</h4>
                        <div class="btn-group" role="group">
                            <a href="activities.php?sort=newest" class="btn btn-outline-primary <?php echo $sort == 'newest' ? 'active' : ''; ?>">
                                <i class="fas fa-clock"></i> 最新
                            </a>
                            <a href="activities.php?sort=hot" class="btn btn-outline-primary <?php echo $sort == 'hot' ? 'active' : ''; ?>">
                                <i class="fas fa-fire"></i> 最热
                            </a>
                            <a href="activities.php?sort=popular" class="btn btn-outline-primary <?php echo $sort == 'popular' ? 'active' : ''; ?>">
                                <i class="fas fa-users"></i> 热门
                            </a>
                        </div>
                    </div>
                    
                    <?php if (empty($activities)): ?>
                    <div class="card shadow-sm">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                            <h4 class="text-muted">暂无活动</h4>
                            <p class="text-muted">当前筛选条件下没有找到活动</p>
                            <a href="activities.php" class="btn btn-primary mt-2">查看所有活动</a>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="row g-4">
                        <?php foreach ($activities as $activity): ?>
                        <div class="col-lg-4 col-md-6">
                            <?php 
                            // 传递给activity_card模板
                            $activityCard = $activity;
                            include 'templates/activity_card.php'; 
                            ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- 分页 -->
            <?php if ($totalPages > 1): ?>
            <nav aria-label="活动分页" class="mt-4">
                <ul class="pagination justify-content-center">
                    <li class="page-item <?php echo $page == 1 ? 'disabled' : ''; ?>">
                        <a class="page-link" href="activities.php?<?php 
                            echo http_build_query(array_merge($_GET, ['page' => $page - 1]));
                        ?>">上一页</a>
                    </li>
                    
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <?php if ($i == 1 || $i == $totalPages || abs($i - $page) <= 2): ?>
                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                            <a class="page-link" href="activities.php?<?php 
                                echo http_build_query(array_merge($_GET, ['page' => $i]));
                            ?>"><?php echo $i; ?></a>
                        </li>
                        <?php elseif (abs($i - $page) == 3): ?>
                        <li class="page-item disabled">
                            <span class="page-link">...</span>
                        </li>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <li class="page-item <?php echo $page == $totalPages ? 'disabled' : ''; ?>">
                        <a class="page-link" href="activities.php?<?php 
                            echo http_build_query(array_merge($_GET, ['page' => $page + 1]));
                        ?>">下一页</a>
                    </li>
                </ul>
            </nav>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// 筛选表单提交
document.getElementById('filterForm').addEventListener('submit', function(e) {
    // 移除空值参数
    const inputs = this.querySelectorAll('input, select');
    inputs.forEach(input => {
        if (!input.value && input.name) {
            // 创建隐藏输入来移除参数
            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = input.name;
            hidden.value = '';
            this.appendChild(hidden);
        }
    });
});

// 平滑滚动
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({ behavior: 'smooth' });
        }
    });
});
</script>

<?php include 'templates/footer.php'; ?>