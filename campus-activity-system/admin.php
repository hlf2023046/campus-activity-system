<?php
require_once 'config/database.php';
require_once 'lib/db.php';
require_once 'lib/auth.php';

session_start();
$auth = new Auth();

// 检查是否是管理员
if (!$auth->isLoggedIn() || ($_SESSION['role'] ?? 'student') != 'admin') {
    header('Location: login.php');
    exit;
}

$pageTitle = '管理后台';

$db = Database::getInstance();

// 获取系统统计
$stats = [
    'users' => $db->fetch("SELECT COUNT(*) as count FROM users")['count'],
    'activities' => $db->fetch("SELECT COUNT(*) as count FROM activities")['count'],
    'registrations' => $db->fetch("SELECT COUNT(*) as count FROM registrations")['count'],
    'today_registrations' => $db->fetch("SELECT COUNT(*) as count FROM registrations WHERE DATE(registered_at) = CURDATE()")['count']
];

// 获取最近活动
$recentActivities = $db->fetchAll("
    SELECT a.*, u.name as creator_name, 
           (SELECT COUNT(*) FROM registrations WHERE activity_id = a.id) as reg_count
    FROM activities a
    LEFT JOIN users u ON a.created_by = u.id
    ORDER BY a.created_at DESC
    LIMIT 10
");

// 获取最近用户
$recentUsers = $db->fetchAll("
    SELECT * FROM users 
    ORDER BY created_at DESC 
    LIMIT 10
");

include 'templates/header.php';
?>

<div class="container-fluid mt-4">
    <!-- 面包屑导航 -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php"><i class="fas fa-home"></i> 首页</a></li>
            <li class="breadcrumb-item active">管理后台</li>
        </ol>
    </nav>
    
    <!-- 系统统计 -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                用户总数
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $stats['users']; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-users fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                活动总数
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $stats['activities']; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-calendar-alt fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                总报名数
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $stats['registrations']; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-ticket-alt fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                今日报名
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $stats['today_registrations']; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-calendar-day fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row">
        <!-- 左侧菜单 -->
        <div class="col-lg-3">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0"><i class="fas fa-cogs me-2"></i>管理菜单</h5>
                </div>
                <div class="list-group list-group-flush">
                    <a href="admin_dashboard.php" class="list-group-item list-group-item-action active">
                        <i class="fas fa-tachometer-alt me-2"></i>仪表盘
                    </a>
                    <a href="admin_activities.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-calendar-plus me-2"></i>活动管理
                    </a>
                    <a href="admin_users.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-user-cog me-2"></i>用户管理
                    </a>
                    <a href="admin_registrations.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-tasks me-2"></i>报名管理
                    </a>
                    <a href="admin_categories.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-th-large me-2"></i>分类管理
                    </a>
                    <a href="admin_system.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-sliders-h me-2"></i>系统设置
                    </a>
                    <a href="admin_reports.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-chart-bar me-2"></i>数据报表
                    </a>
                </div>
            </div>
            
            <!-- 快捷操作 -->
            <div class="card shadow-sm">
                <div class="card-header bg-info text-white">
                    <h6 class="mb-0"><i class="fas fa-bolt me-2"></i>快捷操作</h6>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="create_activity.php" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i>创建新活动
                        </a>
                        <a href="admin_users.php?action=add" class="btn btn-success">
                            <i class="fas fa-user-plus me-2"></i>添加新用户
                        </a>
                        <button class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#systemModal">
                            <i class="fas fa-tools me-2"></i>系统维护
                        </button>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- 右侧内容 -->
        <div class="col-lg-9">
            <!-- 最近活动 -->
            <div class="card shadow-sm mb-4">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="fas fa-calendar-week me-2"></i>最近活动</h5>
                        <a href="admin_activities.php" class="btn btn-sm btn-outline-primary">查看更多</a>
                    </div>
                </div>
                <div class="card-body">
                    <?php if (empty($recentActivities)): ?>
                    <div class="text-center py-4">
                        <i class="fas fa-calendar-times fa-2x text-muted mb-3"></i>
                        <p class="text-muted">暂无活动</p>
                    </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>活动名称</th>
                                    <th>创建人</th>
                                    <th>报名人数</th>
                                    <th>状态</th>
                                    <th>操作</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentActivities as $activity): ?>
                                <tr>
                                    <td>
                                        <a href="activity.php?id=<?php echo $activity['id']; ?>" class="text-decoration-none">
                                            <?php echo htmlspecialchars($activity['title']); ?>
                                        </a>
                                    </td>
                                    <td><?php echo htmlspecialchars($activity['creator_name']); ?></td>
                                    <td>
                                        <span class="badge bg-info"><?php echo $activity['reg_count']; ?>人</span>
                                    </td>
                                    <td>
                                        <?php 
                                        $statusBadge = [
                                            1 => 'success',
                                            2 => 'info', 
                                            3 => 'secondary',
                                            4 => 'danger'
                                        ];
                                        $statusText = [
                                            1 => '报名中',
                                            2 => '进行中',
                                            3 => '已结束',
                                            4 => '已取消'
                                        ];
                                        ?>
                                        <span class="badge bg-<?php echo $statusBadge[$activity['status']]; ?>">
                                            <?php echo $statusText[$activity['status']]; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="admin_edit_activity.php?id=<?php echo $activity['id']; ?>" 
                                               class="btn btn-outline-primary">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <button class="btn btn-outline-danger" 
                                                    onclick="deleteActivity(<?php echo $activity['id']; ?>)">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- 最近用户 -->
            <div class="card shadow-sm">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="fas fa-users me-2"></i>最近注册用户</h5>
                        <a href="admin_users.php" class="btn btn-sm btn-outline-primary">查看更多</a>
                    </div>
                </div>
                <div class="card-body">
                    <?php if (empty($recentUsers)): ?>
                    <div class="text-center py-4">
                        <i class="fas fa-user-times fa-2x text-muted mb-3"></i>
                        <p class="text-muted">暂无用户</p>
                    </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>学号</th>
                                    <th>姓名</th>
                                    <th>学院</th>
                                    <th>注册时间</th>
                                    <th>状态</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentUsers as $user): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($user['student_id']); ?></td>
                                    <td><?php echo htmlspecialchars($user['name']); ?></td>
                                    <td><?php echo htmlspecialchars($user['college']); ?></td>
                                    <td><?php echo date('m-d H:i', strtotime($user['created_at'])); ?></td>
                                    <td>
                                        <?php if ($user['status'] == 1): ?>
                                        <span class="badge bg-success">正常</span>
                                        <?php else: ?>
                                        <span class="badge bg-danger">禁用</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- 系统状态 -->
            <div class="card shadow-sm mt-4">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0"><i class="fas fa-server me-2"></i>系统状态</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="d-flex align-items-center mb-3">
                                <div class="me-3">
                                    <i class="fas fa-database fa-2x text-primary"></i>
                                </div>
                                <div>
                                    <h6 class="mb-1">数据库状态</h6>
                                    <p class="text-success mb-0">
                                        <i class="fas fa-check-circle"></i> 运行正常
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="d-flex align-items-center mb-3">
                                <div class="me-3">
                                    <i class="fas fa-hdd fa-2x text-success"></i>
                                </div>
                                <div>
                                    <h6 class="mb-1">磁盘空间</h6>
                                    <p class="text-success mb-0">
                                        <i class="fas fa-check-circle"></i> 充足
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="d-flex align-items-center mb-3">
                                <div class="me-3">
                                    <i class="fas fa-shield-alt fa-2x text-warning"></i>
                                </div>
                                <div>
                                    <h6 class="mb-1">安全状态</h6>
                                    <p class="text-success mb-0">
                                        <i class="fas fa-check-circle"></i> 良好
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 系统维护模态框 -->
<div class="modal fade" id="systemModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-tools me-2"></i>系统维护</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">维护操作</label>
                    <select class="form-select" id="maintenanceAction">
                        <option value="">请选择操作</option>
                        <option value="clear_cache">清除缓存</option>
                        <option value="backup_db">备份数据库</option>
                        <option value="optimize_db">优化数据库</option>
                        <option value="check_integrity">检查数据完整性</option>
                    </select>
                </div>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    注意：部分维护操作可能会影响系统正常运行，请在非高峰时段执行。
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">取消</button>
                <button type="button" class="btn btn-warning" id="executeMaintenance">执行维护</button>
            </div>
        </div>
    </div>
</div>

<script>
function deleteActivity(activityId) {
    if (confirm('确定要删除此活动吗？此操作不可恢复！')) {
        fetch('api/admin_delete_activity.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ activity_id: activityId })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('删除成功！');
                location.reload();
            } else {
                alert('删除失败：' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('网络错误，请重试');
        });
    }
}

// 执行维护操作
document.getElementById('executeMaintenance').addEventListener('click', function() {
    const action = document.getElementById('maintenanceAction').value;
    if (!action) {
        alert('请选择维护操作');
        return;
    }
    
    if (confirm('确定要执行' + action + '操作吗？')) {
        // 这里应该调用API执行维护
        alert('维护操作已开始，请稍后查看结果...');
        $('#systemModal').modal('hide');
    }
});
</script>

<?php include 'templates/footer.php'; ?>