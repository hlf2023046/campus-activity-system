<?php
require_once 'config/database.php';
require_once 'lib/db.php';
require_once 'lib/auth.php';

session_start();
$auth = new Auth();

if (!$auth->isLoggedIn()) {
    header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

$pageTitle = '我的报名';

// 获取查询参数
$status = isset($_GET['status']) ? $_GET['status'] : 'all';
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

try {
    $db = Database::getInstance();
    $userId = $_SESSION['user_id'];
    
    // 构建查询条件
    $where = ['r.user_id = ?'];
    $params = [$userId];
    
    if ($status == 'active') {
        $where[] = 'a.status = 1';
    } elseif ($status == 'attended') {
        $where[] = 'r.status = 3';
    } elseif ($status == 'cancelled') {
        $where[] = 'r.status = 2';
    }
    
    $whereClause = 'WHERE ' . implode(' AND ', $where);
    
    // 获取总记录数
    $countSql = "SELECT COUNT(*) as total 
                 FROM registrations r
                 JOIN activities a ON r.activity_id = a.id
                 $whereClause";
    $totalResult = $db->fetch($countSql, $params);
    $total = $totalResult['total'];
    $totalPages = ceil($total / $perPage);
    
    // 获取报名记录
    $sql = "SELECT 
                r.*,
                a.title as activity_title,
                a.location,
                a.activity_date,
                a.activity_time,
                a.registration_end,
                a.status as activity_status,
                c.name as category_name,
                CASE 
                    WHEN r.status = 1 THEN '报名成功'
                    WHEN r.status = 2 THEN '已取消'
                    WHEN r.status = 3 THEN '已参加'
                    ELSE '未知'
                END as status_text,
                CASE 
                    WHEN a.status = 1 THEN '报名中'
                    WHEN a.status = 2 THEN '进行中'
                    WHEN a.status = 3 THEN '已结束'
                    ELSE '已取消'
                END as activity_status_text
            FROM registrations r
            JOIN activities a ON r.activity_id = a.id
            LEFT JOIN categories c ON a.category_id = c.id
            $whereClause
            ORDER BY r.registered_at DESC
            LIMIT ? OFFSET ?";
    
    $params[] = $perPage;
    $params[] = $offset;
    
    $registrations = $db->fetchAll($sql, $params);
    
    // 获取报名统计
    $stats = $db->fetch("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN r.status = 1 THEN 1 ELSE 0 END) as active,
            SUM(CASE WHEN r.status = 3 THEN 1 ELSE 0 END) as attended,
            SUM(CASE WHEN r.status = 2 THEN 1 ELSE 0 END) as cancelled
        FROM registrations r
        WHERE r.user_id = ?
    ", [$userId]);
    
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
            <li class="breadcrumb-item active">我的报名</li>
        </ol>
    </nav>
    
    <div class="row">
        <!-- 左侧菜单 -->
        <div class="col-lg-3">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-user-circle me-2"></i>个人中心</h5>
                </div>
                <div class="list-group list-group-flush">
                    <a href="my_registrations.php" class="list-group-item list-group-item-action active">
                        <i class="fas fa-ticket-alt me-2"></i>我的报名
                    </a>
                    <a href="profile.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-id-card me-2"></i>个人信息
                    </a>
                    <a href="my_favorites.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-star me-2"></i>我的收藏
                    </a>
                    <a href="my_messages.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-envelope me-2"></i>我的消息
                    </a>
                    <a href="change_password.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-key me-2"></i>修改密码
                    </a>
                </div>
            </div>
            
            <!-- 报名统计 -->
            <div class="card shadow-sm">
                <div class="card-header bg-info text-white">
                    <h6 class="mb-0"><i class="fas fa-chart-pie me-2"></i>报名统计</h6>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2">
                            <i class="fas fa-ticket-alt text-primary me-2"></i>
                            总报名：<strong><?php echo $stats['total']; ?></strong> 次
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            进行中：<strong><?php echo $stats['active']; ?></strong> 个
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-user-check text-info me-2"></i>
                            已参加：<strong><?php echo $stats['attended']; ?></strong> 个
                        </li>
                        <li>
                            <i class="fas fa-times-circle text-danger me-2"></i>
                            已取消：<strong><?php echo $stats['cancelled']; ?></strong> 个
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        
        <!-- 右侧内容 -->
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4><i class="fas fa-ticket-alt me-2"></i>我的报名记录</h4>
                <div class="btn-group" role="group">
                    <a href="my_registrations.php" 
                       class="btn btn-outline-primary <?php echo $status == 'all' ? 'active' : ''; ?>">
                        全部
                    </a>
                    <a href="my_registrations.php?status=active" 
                       class="btn btn-outline-primary <?php echo $status == 'active' ? 'active' : ''; ?>">
                        进行中
                    </a>
                    <a href="my_registrations.php?status=attended" 
                       class="btn btn-outline-primary <?php echo $status == 'attended' ? 'active' : ''; ?>">
                        已参加
                    </a>
                    <a href="my_registrations.php?status=cancelled" 
                       class="btn btn-outline-primary <?php echo $status == 'cancelled' ? 'active' : ''; ?>">
                        已取消
                    </a>
                </div>
            </div>
            
            <?php if (empty($registrations)): ?>
            <div class="card shadow-sm">
                <div class="card-body text-center py-5">
                    <i class="fas fa-ticket-alt fa-3x text-muted mb-3"></i>
                    <h4 class="text-muted">暂无报名记录</h4>
                    <p class="text-muted mb-4">您还没有报名任何活动</p>
                    <a href="activities.php" class="btn btn-primary">
                        <i class="fas fa-calendar-plus me-2"></i>去报名活动
                    </a>
                </div>
            </div>
            <?php else: ?>
            
            <!-- 报名列表 -->
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>活动名称</th>
                            <th>报名时间</th>
                            <th>活动时间</th>
                            <th>状态</th>
                            <th>操作</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($registrations as $reg): ?>
                        <tr>
                            <td>
                                <a href="activity.php?id=<?php echo $reg['activity_id']; ?>" 
                                   class="text-decoration-none">
                                    <strong><?php echo htmlspecialchars($reg['activity_title']); ?></strong>
                                    <br>
                                    <small class="text-muted">
                                        <i class="fas fa-map-marker-alt"></i> 
                                        <?php echo htmlspecialchars($reg['location']); ?>
                                    </small>
                                </a>
                            </td>
                            <td>
                                <?php echo date('Y-m-d', strtotime($reg['registered_at'])); ?><br>
                                <small class="text-muted">
                                    <?php echo date('H:i', strtotime($reg['registered_at'])); ?>
                                </small>
                            </td>
                            <td>
                                <?php echo $reg['activity_date']; ?><br>
                                <small class="text-muted"><?php echo $reg['activity_time']; ?></small>
                            </td>
                            <td>
                                <?php if ($reg['activity_status'] == 1): ?>
                                <span class="badge bg-success"><?php echo $reg['status_text']; ?></span>
                                <br>
                                <small class="text-muted"><?php echo $reg['activity_status_text']; ?></small>
                                <?php elseif ($reg['activity_status'] == 2): ?>
                                <span class="badge bg-info"><?php echo $reg['activity_status_text']; ?></span>
                                <?php else: ?>
                                <span class="badge bg-secondary"><?php echo $reg['activity_status_text']; ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm" role="group">
                                    <a href="activity.php?id=<?php echo $reg['activity_id']; ?>" 
                                       class="btn btn-outline-primary" title="查看活动">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <?php if ($reg['activity_status'] == 1 && $reg['status'] == 1): ?>
                                    <button type="button" class="btn btn-outline-danger" 
                                            onclick="cancelRegistration(<?php echo $reg['id']; ?>)"
                                            title="取消报名">
                                        <i class="fas fa-times"></i>
                                    </button>
                                    <?php endif; ?>
                                    <?php if ($reg['activity_status'] == 2): ?>
                                    <button type="button" class="btn btn-outline-success" 
                                            onclick="confirmAttendance(<?php echo $reg['id']; ?>)"
                                            title="确认参加">
                                        <i class="fas fa-check"></i>
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- 分页 -->
            <?php if ($totalPages > 1): ?>
            <nav aria-label="报名记录分页" class="mt-4">
                <ul class="pagination justify-content-center">
                    <li class="page-item <?php echo $page == 1 ? 'disabled' : ''; ?>">
                        <a class="page-link" href="my_registrations.php?<?php 
                            echo http_build_query(array_merge($_GET, ['page' => $page - 1]));
                        ?>">上一页</a>
                    </li>
                    
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <?php if ($i == 1 || $i == $totalPages || abs($i - $page) <= 2): ?>
                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                            <a class="page-link" href="my_registrations.php?<?php 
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
                        <a class="page-link" href="my_registrations.php?<?php 
                            echo http_build_query(array_merge($_GET, ['page' => $page + 1]));
                        ?>">下一页</a>
                    </li>
                </ul>
            </nav>
            <?php endif; ?>
            
            <?php endif; ?>
            
            <!-- 操作说明 -->
            <div class="card shadow-sm mt-4">
                <div class="card-header bg-light">
                    <h6 class="mb-0"><i class="fas fa-info-circle me-2"></i>操作说明</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>报名状态说明：</h6>
                            <ul class="small">
                                <li><span class="badge bg-success">报名成功</span> - 已成功报名，活动开始前可取消</li>
                                <li><span class="badge bg-info">进行中</span> - 活动正在进行中</li>
                                <li><span class="badge bg-secondary">已结束</span> - 活动已结束</li>
                                <li><span class="badge bg-danger">已取消</span> - 您已取消此活动的报名</li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <h6>注意事项：</h6>
                            <ul class="small">
                                <li>活动开始前24小时不可取消报名</li>
                                <li>如需取消报名，请至少提前24小时操作</li>
                                <li>多次无故缺席会影响您的信用评级</li>
                                <li>如有问题，请联系活动组织者</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 取消报名确认模态框 -->
<div class="modal fade" id="cancelModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-exclamation-triangle me-2 text-warning"></i>确认取消报名</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>确定要取消此活动的报名吗？</p>
                <div class="alert alert-warning">
                    <i class="fas fa-info-circle me-2"></i>
                    注意：取消报名后，如需再次参加需要重新报名，且可能因名额已满而无法报名。
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" id="confirmCancel">
                    <label class="form-check-label" for="confirmCancel">
                        我确认要取消报名
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">关闭</button>
                <button type="button" class="btn btn-danger" id="confirmCancelBtn" disabled>确认取消</button>
            </div>
        </div>
    </div>
</div>

<script>
let currentRegistrationId = null;

function cancelRegistration(registrationId) {
    currentRegistrationId = registrationId;
    $('#cancelModal').modal('show');
}

function confirmAttendance(registrationId) {
    if (confirm('确认已参加此活动吗？')) {
        fetch('api/attendance.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ registration_id: registrationId })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('确认成功！');
                location.reload();
            } else {
                alert('确认失败：' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('网络错误，请重试');
        });
    }
}

// 确认取消复选框
document.getElementById('confirmCancel').addEventListener('change', function() {
    document.getElementById('confirmCancelBtn').disabled = !this.checked;
});

// 执行取消报名
document.getElementById('confirmCancelBtn').addEventListener('click', function() {
    if (!currentRegistrationId) return;
    
    fetch('api/cancel_registration.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ registration_id: currentRegistrationId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('取消报名成功！');
            location.reload();
        } else {
            alert('取消失败：' + data.message);
        }
        $('#cancelModal').modal('hide');
    })
    .catch(error => {
        console.error('Error:', error);
        alert('网络错误，请重试');
        $('#cancelModal').modal('hide');
    });
});

// 页面加载完成后的操作
$(document).ready(function() {
    // 工具提示
    $('[title]').tooltip();
});
</script>

<?php include 'templates/footer.php'; ?>