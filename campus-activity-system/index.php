<?php
require_once 'config/database.php';
require_once 'lib/db.php';
require_once 'lib/auth.php';

session_start();

// 设置页面标题
$pageTitle = '首页';

// 获取活动列表
$db = Database::getInstance();

// 获取热门活动（按浏览量）
$hotActivities = $db->fetchAll("
    SELECT a.*, c.name as category_name, 
           (a.capacity - a.registered) as remaining
    FROM activities a
    LEFT JOIN categories c ON a.category_id = c.id
    WHERE a.status = 1 AND a.registration_end > NOW()
    ORDER BY a.views DESC, a.registered DESC
    LIMIT 6
");

// 获取最新活动
$newActivities = $db->fetchAll("
    SELECT a.*, c.name as category_name,
           (a.capacity - a.registered) as remaining
    FROM activities a
    LEFT JOIN categories c ON a.category_id = c.id
    WHERE a.status = 1 AND a.registration_end > NOW()
    ORDER BY a.created_at DESC
    LIMIT 6
");

// 获取分类
$categories = $db->fetchAll("SELECT * FROM categories WHERE status = 1 ORDER BY sort_order");

include 'templates/header.php';
?>

<!-- 轮播图 -->
<div class="container mt-4">
    <div id="activityCarousel" class="carousel slide" data-bs-ride="carousel">
        <div class="carousel-indicators">
            <button type="button" data-bs-target="#activityCarousel" data-bs-slide-to="0" class="active"></button>
            <button type="button" data-bs-target="#activityCarousel" data-bs-slide-to="1"></button>
            <button type="button" data-bs-target="#activityCarousel" data-bs-slide-to="2"></button>
        </div>
        <div class="carousel-inner rounded-3" style="height: 400px;">
            <div class="carousel-item active">
                <div class="activity-image h-100" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    <div class="text-center text-white p-5">
                        <h1 class="display-4 fw-bold">校园科技创新大赛</h1>
                        <p class="lead">展现你的创新才华，赢取丰厚奖金和实习机会</p>
                        <a href="/activity.php?id=1" class="btn btn-light btn-lg mt-3">立即报名</a>
                    </div>
                </div>
            </div>
            <div class="carousel-item">
                <div class="activity-image h-100" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                    <div class="text-center text-white p-5">
                        <h1 class="display-4 fw-bold">校园歌手大赛</h1>
                        <p class="lead">用歌声唱响青春，争夺校园歌王荣誉</p>
                        <a href="/activity.php?id=2" class="btn btn-light btn-lg mt-3">立即报名</a>
                    </div>
                </div>
            </div>
            <div class="carousel-item">
                <div class="activity-image h-100" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                    <div class="text-center text-white p-5">
                        <h1 class="display-4 fw-bold">秋季运动会</h1>
                        <p class="lead">挥洒汗水，展现运动风采</p>
                        <a href="/activity.php?id=3" class="btn btn-light btn-lg mt-3">立即报名</a>
                    </div>
                </div>
            </div>
        </div>
        <button class="carousel-control-prev" type="button" data-bs-target="#activityCarousel" data-bs-slide="prev">
            <span class="carousel-control-prev-icon"></span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#activityCarousel" data-bs-slide="next">
            <span class="carousel-control-next-icon"></span>
        </button>
    </div>
</div>

<!-- 活动分类 -->
<div class="container mt-5">
    <h2 class="mb-4"><i class="fas fa-th-large me-2"></i>活动分类</h2>
    <div class="row g-4">
        <?php foreach ($categories as $category): ?>
        <div class="col-md-3 col-sm-6">
            <a href="/activities.php?category_id=<?php echo $category['id']; ?>" 
               class="text-decoration-none">
                <div class="card h-100 border-0 shadow-sm hover-shadow">
                    <div class="card-body text-center">
                        <div class="mb-3">
                            <?php
                            $icons = [
                                1 => 'fas fa-chalkboard-teacher',
                                2 => 'fas fa-music',
                                3 => 'fas fa-running',
                                4 => 'fas fa-users',
                                5 => 'fas fa-hands-helping',
                                6 => 'fas fa-briefcase'
                            ];
                            $icon = $icons[$category['id']] ?? 'fas fa-calendar-alt';
                            ?>
                            <i class="<?php echo $icon; ?> fa-3x text-primary"></i>
                        </div>
                        <h5 class="card-title"><?php echo htmlspecialchars($category['name']); ?></h5>
                        <p class="text-muted small"><?php echo htmlspecialchars($category['description']); ?></p>
                    </div>
                </div>
            </a>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- 热门活动 -->
<div class="container mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-fire me-2"></i>热门活动</h2>
        <a href="/activities.php" class="btn btn-outline-primary">查看更多 <i class="fas fa-arrow-right ms-1"></i></a>
    </div>
    
    <div class="row g-4" id="hotActivities">
        <?php foreach ($hotActivities as $activity): ?>
        <div class="col-lg-4 col-md-6">
            <?php include 'templates/activity_card.php'; ?>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- 最新活动 -->
<div class="container mt-5 mb-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-newspaper me-2"></i>最新活动</h2>
        <a href="/activities.php?sort=newest" class="btn btn-outline-primary">查看更多 <i class="fas fa-arrow-right ms-1"></i></a>
    </div>
    
    <div class="row g-4" id="newActivities">
        <?php foreach ($newActivities as $activity): ?>
        <div class="col-lg-4 col-md-6">
            <?php include 'templates/activity_card.php'; ?>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- 系统统计 -->
<div class="container mt-5">
    <div class="row g-4">
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center">
                    <i class="fas fa-calendar-check fa-2x text-primary mb-3"></i>
                    <h3 class="mb-2">
                        <?php 
                        $count = $db->fetch("SELECT COUNT(*) as count FROM activities WHERE status = 1")['count'];
                        echo $count;
                        ?>
                    </h3>
                    <p class="text-muted mb-0">进行中活动</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center">
                    <i class="fas fa-users fa-2x text-success mb-3"></i>
                    <h3 class="mb-2">
                        <?php 
                        $count = $db->fetch("SELECT COUNT(*) as count FROM registrations")['count'];
                        echo $count;
                        ?>
                    </h3>
                    <p class="text-muted mb-0">总报名人数</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center">
                    <i class="fas fa-user-graduate fa-2x text-info mb-3"></i>
                    <h3 class="mb-2">
                        <?php 
                        $count = $db->fetch("SELECT COUNT(*) as count FROM users")['count'];
                        echo $count;
                        ?>
                    </h3>
                    <p class="text-muted mb-0">注册用户</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center">
                    <i class="fas fa-eye fa-2x text-warning mb-3"></i>
                    <h3 class="mb-2">
                        <?php 
                        $count = $db->fetch("SELECT SUM(views) as total FROM activities")['total'] ?? 0;
                        echo $count;
                        ?>
                    </h3>
                    <p class="text-muted mb-0">累计浏览量</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 验证码模态框 -->
<div class="modal fade" id="captchaModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-shield-alt me-2"></i>验证码验证</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="captchaActivityId">
                <p class="mb-3">请输入下方验证码完成报名：</p>
                
                <div class="captcha-container mb-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="captcha-code" id="captchaText"></div>
                        </div>
                        <button type="button" class="btn btn-link" onclick="refreshCaptcha()">
                            <i class="fas fa-redo"></i> 刷新
                        </button>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="captchaInput" class="form-label">验证码</label>
                    <input type="text" class="form-control" id="captchaInput" 
                           placeholder="请输入验证码" autocomplete="off">
                </div>
                
                <div class="alert alert-info small">
                    <i class="fas fa-info-circle me-2"></i>
                    为防止刷票行为，每次报名都需要验证码验证。
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">取消</button>
                <button type="button" class="btn btn-primary" id="submitRegistrationBtn" onclick="submitRegistration()">
                    确认报名
                </button>
            </div>
        </div>
    </div>
</div>

<?php include 'templates/footer.php'; ?>