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

$pageTitle = '个人资料';

$db = Database::getInstance();
$userId = $_SESSION['user_id'];

// 获取用户信息
$user = $db->fetch("SELECT * FROM users WHERE id = ?", [$userId]);

if (!$user) {
    header('Location: logout.php');
    exit;
}

// 获取用户统计信息
$stats = $db->fetch("
    SELECT 
        COUNT(*) as total_registrations,
        COUNT(DISTINCT activity_id) as unique_activities,
        SUM(CASE WHEN DATE(registered_at) = CURDATE() THEN 1 ELSE 0 END) as today_registrations
    FROM registrations 
    WHERE user_id = ? AND status = 1
", [$userId]);

// 获取最近报名
$recentRegistrations = $db->fetchAll("
    SELECT r.*, a.title, a.activity_date
    FROM registrations r
    JOIN activities a ON r.activity_id = a.id
    WHERE r.user_id = ? AND r.status = 1
    ORDER BY r.registered_at DESC
    LIMIT 5
", [$userId]);

$message = '';
$error = '';

// 处理表单提交
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        $name = $_POST['name'] ?? '';
        $college = $_POST['college'] ?? '';
        $email = $_POST['email'] ?? '';
        $phone = $_POST['phone'] ?? '';
        
        if (empty($name) || empty($college)) {
            $error = '姓名和学院不能为空';
        } elseif (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = '邮箱格式不正确';
        } elseif (!empty($phone) && !preg_match('/^1[3-9]\d{9}$/', $phone)) {
            $error = '手机号格式不正确';
        } else {
            try {
                $db->update('users', [
                    'name' => $name,
                    'college' => $college,
                    'email' => $email,
                    'phone' => $phone,
                    'updated_at' => date('Y-m-d H:i:s')
                ], 'id = ?', [$userId]);
                
                // 更新会话中的姓名和学院
                $_SESSION['name'] = $name;
                $_SESSION['college'] = $college;
                
                $message = '个人资料更新成功！';
                $user = $db->fetch("SELECT * FROM users WHERE id = ?", [$userId]); // 刷新用户信息
            } catch (Exception $e) {
                $error = '更新失败：' . $e->getMessage();
            }
        }
    }
}

include 'templates/header.php';
?>

<div class="container mt-4">
    <!-- 面包屑导航 -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php"><i class="fas fa-home"></i> 首页</a></li>
            <li class="breadcrumb-item"><a href="my_registrations.php">个人中心</a></li>
            <li class="breadcrumb-item active">个人资料</li>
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
                    <a href="my_registrations.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-ticket-alt me-2"></i>我的报名
                    </a>
                    <a href="profile.php" class="list-group-item list-group-item-action active">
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
            
            <!-- 用户统计 -->
            <div class="card shadow-sm">
                <div class="card-header bg-info text-white">
                    <h6 class="mb-0"><i class="fas fa-chart-line me-2"></i>活动统计</h6>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2">
                            <i class="fas fa-ticket-alt text-primary me-2"></i>
                            总报名次数：<strong><?php echo $stats['total_registrations']; ?></strong>
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-calendar-check text-success me-2"></i>
                            参与活动数：<strong><?php echo $stats['unique_activities']; ?></strong>
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-calendar-day text-warning me-2"></i>
                            今日报名：<strong><?php echo $stats['today_registrations']; ?></strong>
                        </li>
                        <li>
                            <i class="fas fa-clock text-secondary me-2"></i>
                            注册时间：<?php echo date('Y-m-d', strtotime($user['created_at'])); ?>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        
        <!-- 右侧内容 -->
        <div class="col-lg-9">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0"><i class="fas fa-user-edit me-2"></i>个人信息管理</h4>
                </div>
                <div class="card-body">
                    
                    <?php if ($message): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i>
                        <?php echo htmlspecialchars($message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        <?php echo htmlspecialchars($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="profile.php">
                        <input type="hidden" name="action" value="update_profile">
                        
                        <div class="row mb-4">
                            <div class="col-md-4 text-center">
                                <div class="mb-3">
                                    <div class="avatar-placeholder rounded-circle bg-primary d-inline-flex align-items-center justify-content-center" 
                                         style="width: 120px; height: 120px; font-size: 48px; color: white;">
                                        <?php echo mb_substr($user['name'], 0, 1, 'UTF-8'); ?>
                                    </div>
                                    <div class="mt-2">
                                        <button type="button" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-camera me-1"></i>更换头像
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">学号</label>
                                            <input type="text" class="form-control" 
                                                   value="<?php echo htmlspecialchars($user['student_id']); ?>" 
                                                   readonly>
                                            <div class="form-text">学号不可修改</div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">用户角色</label>
                                            <input type="text" class="form-control" 
                                                   value="<?php echo ($user['role'] ?? 'student') == 'admin' ? '管理员' : '普通用户'; ?>" 
                                                   readonly>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="name" class="form-label">姓名 <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="name" name="name" 
                                           value="<?php echo htmlspecialchars($user['name']); ?>" 
                                           required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="college" class="form-label">学院 <span class="text-danger">*</span></label>
                                    <select class="form-select" id="college" name="college" required>
                                        <option value="">请选择学院</option>
                                        <option value="计算机学院" <?php echo $user['college'] == '计算机学院' ? 'selected' : ''; ?>>计算机学院</option>
                                        <option value="电子信息学院" <?php echo $user['college'] == '电子信息学院' ? 'selected' : ''; ?>>电子信息学院</option>
                                        <option value="机械工程学院" <?php echo $user['college'] == '机械工程学院' ? 'selected' : ''; ?>>机械工程学院</option>
                                        <option value="土木建筑学院" <?php echo $user['college'] == '土木建筑学院' ? 'selected' : ''; ?>>土木建筑学院</option>
                                        <option value="经济管理学院" <?php echo $user['college'] == '经济管理学院' ? 'selected' : ''; ?>>经济管理学院</option>
                                        <option value="艺术学院" <?php echo $user['college'] == '艺术学院' ? 'selected' : ''; ?>>艺术学院</option>
                                        <option value="外国语学院" <?php echo $user['college'] == '外国语学院' ? 'selected' : ''; ?>>外国语学院</option>
                                        <option value="其他" <?php echo $user['college'] == '其他' ? 'selected' : ''; ?>>其他</option>
                                    </select>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="email" class="form-label">电子邮箱</label>
                                            <input type="email" class="form-control" id="email" name="email" 
                                                   value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="phone" class="form-label">手机号</label>
                                            <input type="tel" class="form-control" id="phone" name="phone" 
                                                   value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-flex justify-content-between">
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="fas fa-save me-2"></i>保存修改
                            </button>
                            <a href="change_password.php" class="btn btn-outline-primary">
                                <i class="fas fa-key me-2"></i>修改密码
                            </a>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- 最近报名 -->
            <?php if (!empty($recentRegistrations)): ?>
            <div class="card shadow-sm mt-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-history me-2"></i>最近报名记录</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>活动名称</th>
                                    <th>报名时间</th>
                                    <th>活动时间</th>
                                    <th>状态</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentRegistrations as $reg): ?>
                                <tr>
                                    <td>
                                        <a href="activity.php?id=<?php echo $reg['activity_id']; ?>" class="text-decoration-none">
                                            <?php echo htmlspecialchars($reg['title']); ?>
                                        </a>
                                    </td>
                                    <td><?php echo date('m-d H:i', strtotime($reg['registered_at'])); ?></td>
                                    <td><?php echo $reg['activity_date']; ?></td>
                                    <td>
                                        <?php if ($reg['status'] == 1): ?>
                                        <span class="badge bg-success">报名成功</span>
                                        <?php else: ?>
                                        <span class="badge bg-secondary">已取消</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="text-center mt-2">
                        <a href="my_registrations.php" class="btn btn-sm btn-outline-primary">
                            查看全部报名记录 <i class="fas fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- 账户安全 -->
            <div class="card shadow-sm mt-4">
                <div class="card-header bg-warning">
                    <h5 class="mb-0"><i class="fas fa-shield-alt me-2"></i>账户安全</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="d-flex align-items-center mb-3">
                                <div class="me-3">
                                    <i class="fas fa-key fa-2x text-primary"></i>
                                </div>
                                <div>
                                    <h6 class="mb-1">登录密码</h6>
                                    <p class="text-muted mb-0">定期修改密码可提高账户安全性</p>
                                </div>
                            </div>
                            <a href="change_password.php" class="btn btn-outline-primary">
                                <i class="fas fa-edit me-2"></i>修改密码
                            </a>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex align-items-center mb-3">
                                <div class="me-3">
                                    <i class="fas fa-mobile-alt fa-2x text-success"></i>
                                </div>
                                <div>
                                    <h6 class="mb-1">安全手机</h6>
                                    <p class="text-muted mb-0">
                                        <?php echo $user['phone'] ? '已绑定：' . htmlspecialchars($user['phone']) : '未绑定手机号'; ?>
                                    </p>
                                </div>
                            </div>
                            <button class="btn btn-outline-success">
                                <i class="fas fa-link me-2"></i><?php echo $user['phone'] ? '更换' : '绑定'; ?>手机
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.avatar-placeholder {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
}
</style>

<script>
// 头像上传预览
document.querySelector('input[type="file"]')?.addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const avatar = document.querySelector('.avatar-placeholder');
            avatar.style.backgroundImage = `url(${e.target.result})`;
            avatar.style.backgroundSize = 'cover';
            avatar.innerHTML = '';
        };
        reader.readAsDataURL(file);
    }
});

// 表单验证
document.querySelector('form').addEventListener('submit', function(e) {
    const name = document.getElementById('name').value.trim();
    const college = document.getElementById('college').value;
    
    if (name.length < 2 || name.length > 10) {
        e.preventDefault();
        alert('姓名长度应为2-10个字符');
        return;
    }
    
    if (!college) {
        e.preventDefault();
        alert('请选择学院');
        return;
    }
});
</script>

<?php include 'templates/footer.php'; ?>