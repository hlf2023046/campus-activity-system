<?php
require_once 'config/database.php';
require_once 'lib/db.php';
require_once 'lib/auth.php';

session_start();
$auth = new Auth();

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: activities.php');
    exit;
}

$activityId = intval($_GET['id']);

try {
    $db = Database::getInstance();
    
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
        header('Location: activities.php?error=not_found');
        exit;
    }
    
    // 更新浏览次数
    $db->query("UPDATE activities SET views = views + 1 WHERE id = ?", [$activityId]);
    
    // 获取相关活动（同一分类）
    $relatedActivities = $db->fetchAll("
        SELECT id, title, location, activity_date, activity_time, registered, capacity
        FROM activities 
        WHERE category_id = ? AND id != ? AND status = 1
        ORDER BY registered DESC 
        LIMIT 3
    ", [$activity['category_id'], $activityId]);
    
    // 检查用户是否已报名
    $isRegistered = false;
    if ($auth->isLoggedIn()) {
        $checkSql = "SELECT id FROM registrations WHERE activity_id = ? AND user_id = ?";
        $registration = $db->fetch($checkSql, [$activityId, $_SESSION['user_id']]);
        $isRegistered = !empty($registration);
    }
    
    // 获取报名用户列表
    $registeredUsers = $db->fetchAll("
        SELECT r.name, r.college, r.registered_at
        FROM registrations r
        WHERE r.activity_id = ? AND r.status = 1
        ORDER BY r.registered_at DESC
        LIMIT 10
    ", [$activityId]);
    
    // 获取报名统计
    $registrationStats = $db->fetch("
        SELECT 
            COUNT(*) as total,
            COUNT(DISTINCT college) as colleges,
            MIN(registered_at) as first_registration,
            MAX(registered_at) as last_registration
        FROM registrations 
        WHERE activity_id = ? AND status = 1
    ", [$activityId]);
    
    $pageTitle = $activity['title'];
    
} catch (Exception $e) {
    die("数据库错误: " . $e->getMessage());
}

include 'templates/header.php';
?>

<div class="container mt-4">
    <!-- 面包屑导航 -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php"><i class="fas fa-home"></i> 首页</a></li>
            <li class="breadcrumb-item"><a href="activities.php">活动列表</a></li>
            <li class="breadcrumb-item active">活动详情</li>
        </ol>
    </nav>
    
    <div class="row">
        <!-- 左侧活动详情 -->
        <div class="col-lg-8">
            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <!-- 活动标题和状态 -->
                    <div class="d-flex justify-content-between align-items-start mb-4">
                        <div>
                            <h1 class="h2 mb-2"><?php echo htmlspecialchars($activity['title']); ?></h1>
                            <div class="d-flex align-items-center">
                                <span class="badge bg-primary me-2">
                                    <?php echo htmlspecialchars($activity['category_name']); ?>
                                </span>
                                <span class="badge <?php 
                                    echo $activity['status'] == 1 ? 'bg-success' : 
                                         ($activity['status'] == 2 ? 'bg-info' : 'bg-secondary');
                                ?>">
                                    <?php echo $activity['status_text']; ?>
                                </span>
                            </div>
                        </div>
                        <div class="text-end">
                            <small class="text-muted d-block">
                                <i class="fas fa-eye"></i> <?php echo $activity['views']; ?> 次浏览
                            </small>
                            <small class="text-muted d-block">
                                <i class="fas fa-calendar-alt"></i> 发布时间：<?php echo date('Y-m-d', strtotime($activity['created_at'])); ?>
                            </small>
                        </div>
                    </div>
                    
                    <!-- 活动基本信息 -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h6 class="card-title text-muted">
                                        <i class="fas fa-map-marker-alt me-2"></i>活动地点
                                    </h6>
                                    <p class="card-text"><?php echo htmlspecialchars($activity['location']); ?></p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h6 class="card-title text-muted">
                                        <i class="fas fa-clock me-2"></i>活动时间
                                    </h6>
                                    <p class="card-text">
                                        <?php echo date('Y年m月d日', strtotime($activity['activity_date'])); ?><br>
                                        <?php echo $activity['activity_time']; ?> 开始
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h6 class="card-title text-muted">
                                        <i class="fas fa-university me-2"></i>组织单位
                                    </h6>
                                    <p class="card-text"><?php echo htmlspecialchars($activity['organizer']); ?></p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h6 class="card-title text-muted">
                                        <i class="fas fa-users me-2"></i>报名情况
                                    </h6>
                                    <p class="card-text">
                                        已报名：<?php echo $activity['registered']; ?> 人<br>
                                        剩余名额：<?php echo $activity['remaining']; ?> 人
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- 报名时间 -->
                    <div class="alert alert-info mb-4">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-calendar-check fa-2x me-3"></i>
                            <div>
                                <h6 class="mb-1">报名时间</h6>
                                <p class="mb-0">
                                    <?php echo date('Y-m-d H:i', strtotime($activity['registration_start'])); ?> 
                                    至 
                                    <?php echo date('Y-m-d H:i', strtotime($activity['registration_end'])); ?>
                                </p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- 活动描述 -->
                    <div class="mb-4">
                        <h4 class="border-bottom pb-2 mb-3">
                            <i class="fas fa-info-circle me-2"></i>活动介绍
                        </h4>
                        <div class="activity-content">
                            <?php echo nl2br(htmlspecialchars($activity['description'])); ?>
                        </div>
                    </div>
                    
                    <!-- 活动详情内容 -->
                    <?php if (!empty($activity['content'])): ?>
                    <div class="mb-4">
                        <h4 class="border-bottom pb-2 mb-3">
                            <i class="fas fa-file-alt me-2"></i>活动详情
                        </h4>
                        <div class="activity-content">
                            <?php echo $activity['content']; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- 报名按钮 -->
                    <div class="d-grid gap-2 d-md-flex justify-content-md-center mb-4">
                        <?php if (!$auth->isLoggedIn()): ?>
                        <a href="login.php?redirect=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>" 
                           class="btn btn-primary btn-lg px-5">
                            <i class="fas fa-sign-in-alt me-2"></i>登录后报名
                        </a>
                        <?php elseif ($isRegistered): ?>
                        <button class="btn btn-success btn-lg px-5" disabled>
                            <i class="fas fa-check-circle me-2"></i>已报名
                        </button>
                        <a href="my_registrations.php" class="btn btn-outline-primary btn-lg px-5">
                            <i class="fas fa-list me-2"></i>查看我的报名
                        </a>
                        <?php elseif ($activity['status'] != 1): ?>
                        <button class="btn btn-secondary btn-lg px-5" disabled>
                            <i class="fas fa-times-circle me-2"></i>活动已<?php echo $activity['status_text']; ?>
                        </button>
                        <?php elseif ($activity['remaining'] <= 0): ?>
                        <button class="btn btn-warning btn-lg px-5" disabled>
                            <i class="fas fa-user-times me-2"></i>名额已满
                        </button>
                        <?php else: ?>
                        <button class="btn btn-primary btn-lg px-5" 
                                onclick="registerForActivity(<?php echo $activity['id']; ?>)">
                            <i class="fas fa-user-plus me-2"></i>立即报名
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- 报名用户列表 -->
            <?php if (!empty($registeredUsers)): ?>
            <div class="card shadow-sm mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-users me-2"></i>已报名用户
                        <small class="text-muted">（最近10位）</small>
                    </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>姓名</th>
                                    <th>学院</th>
                                    <th>报名时间</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($registeredUsers as $user): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($user['name']); ?></td>
                                    <td><?php echo htmlspecialchars($user['college']); ?></td>
                                    <td><?php echo date('m-d H:i', strtotime($user['registered_at'])); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if ($registrationStats['total'] > 10): ?>
                    <div class="text-center mt-2">
                        <a href="activity_registrations.php?id=<?php echo $activityId; ?>" class="btn btn-sm btn-outline-primary">
                            查看全部 <?php echo $registrationStats['total']; ?> 位报名者
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- 右侧边栏 -->
        <div class="col-lg-4">
            <!-- 报名统计 -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0"><i class="fas fa-chart-bar me-2"></i>报名统计</h5>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6">
                            <div class="display-6 text-primary"><?php echo $activity['registered']; ?></div>
                            <small class="text-muted">已报名</small>
                        </div>
                        <div class="col-6">
                            <div class="display-6 text-success"><?php echo $activity['remaining']; ?></div>
                            <small class="text-muted">剩余名额</small>
                        </div>
                    </div>
                    <div class="progress mt-3" style="height: 20px;">
                        <?php 
                        $percentage = $activity['capacity'] > 0 ? 
                            ($activity['registered'] / $activity['capacity']) * 100 : 0;
                        ?>
                        <div class="progress-bar bg-success" role="progressbar" 
                             style="width: <?php echo $percentage; ?>%"
                             aria-valuenow="<?php echo $percentage; ?>" 
                             aria-valuemin="0" 
                             aria-valuemax="100">
                            <?php echo round($percentage, 1); ?>%
                        </div>
                    </div>
                    <div class="mt-3">
                        <small class="text-muted">
                            <i class="fas fa-info-circle me-1"></i>
                            总容量：<?php echo $activity['capacity']; ?> 人
                        </small>
                    </div>
                </div>
            </div>
            
            <!-- 相关活动 -->
            <?php if (!empty($relatedActivities)): ?>
            <div class="card shadow-sm mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-link me-2"></i>相关活动</h5>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush">
                        <?php foreach ($relatedActivities as $related): ?>
                        <a href="activity.php?id=<?php echo $related['id']; ?>" 
                           class="list-group-item list-group-item-action">
                            <div class="d-flex w-100 justify-content-between">
                                <h6 class="mb-1"><?php echo htmlspecialchars($related['title']); ?></h6>
                                <small class="text-muted">
                                    <?php echo $related['registered']; ?>/<?php echo $related['capacity']; ?>
                                </small>
                            </div>
                            <small class="text-muted">
                                <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($related['location']); ?>
                                <br>
                                <i class="fas fa-calendar-alt"></i> <?php echo $related['activity_date']; ?>
                            </small>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- 快速操作 -->
            <div class="card shadow-sm">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-bolt me-2"></i>快速操作</h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="activities.php?category_id=<?php echo $activity['category_id']; ?>" 
                           class="btn btn-outline-primary">
                            <i class="fas fa-list me-2"></i>查看同类活动
                        </a>
                        <button class="btn btn-outline-info" onclick="shareActivity()">
                            <i class="fas fa-share-alt me-2"></i>分享活动
                        </button>
                        <a href="javascript:window.print()" class="btn btn-outline-secondary">
                            <i class="fas fa-print me-2"></i>打印页面
                        </a>
                        <?php if ($auth->isLoggedIn()): ?>
                        <button class="btn btn-outline-warning" onclick="addToFavorites(<?php echo $activityId; ?>)">
                            <i class="fas fa-star me-2"></i>收藏活动
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 分享模态框 -->
<div class="modal fade" id="shareModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-share-alt me-2"></i>分享活动</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">分享链接</label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="shareLink" 
                               value="<?php echo "http://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']; ?>" 
                               readonly>
                        <button class="btn btn-outline-secondary" type="button" onclick="copyShareLink()">
                            <i class="fas fa-copy"></i>
                        </button>
                    </div>
                </div>
                <div class="text-center">
                    <button class="btn btn-outline-primary me-2">
                        <i class="fab fa-weixin"></i>
                    </button>
                    <button class="btn btn-outline-info me-2">
                        <i class="fab fa-qq"></i>
                    </button>
                    <button class="btn btn-outline-danger me-2">
                        <i class="fab fa-weibo"></i>
                    </button>
                    <button class="btn btn-outline-dark">
                        <i class="fas fa-envelope"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function registerForActivity(activityId) {
    // 这里应该打开报名模态框
    // 暂时先跳转到报名确认页面
    window.location.href = 'register_confirm.php?id=' + activityId;
}

function shareActivity() {
    $('#shareModal').modal('show');
}

function copyShareLink() {
    const linkInput = document.getElementById('shareLink');
    linkInput.select();
    document.execCommand('copy');
    
    // 显示成功提示
    const originalText = '复制链接';
    const copyBtn = event.target.closest('button');
    copyBtn.innerHTML = '<i class="fas fa-check"></i> 已复制';
    
    setTimeout(() => {
        copyBtn.innerHTML = '<i class="fas fa-copy"></i>';
    }, 2000);
}

function addToFavorites(activityId) {
    fetch('api/favorite.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ activity_id: activityId, action: 'add' })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('已添加到收藏！');
        } else {
            alert('收藏失败：' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('网络错误，请重试');
    });
}
</script>

<?php include 'templates/footer.php'; ?>