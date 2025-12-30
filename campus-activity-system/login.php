<?php
require_once 'config/database.php';
require_once 'lib/db.php';
require_once 'lib/auth.php';

session_start();

// 如果已登录，跳转到首页
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';

// 处理登录表单提交
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $studentId = $_POST['student_id'] ?? '';
    $password = $_POST['password'] ?? '';
    $captcha = $_POST['captcha'] ?? '';
    
    // 验证码检查
    if (empty($_SESSION['captcha']) || strtolower($captcha) !== strtolower($_SESSION['captcha'])) {
        $error = '验证码错误';
    } else {
        // 清除验证码
        unset($_SESSION['captcha']);
        
        // 验证输入
        if (empty($studentId) || empty($password)) {
            $error = '学号和密码不能为空';
        } else {
            $auth = new Auth();
            $result = $auth->login($studentId, $password);
            
            if ($result['success']) {
                // 登录成功，跳转到首页
                header('Location: index.php');
                exit;
            } else {
                $error = $result['message'];
            }
        }
    }
}

// 生成验证码
require_once 'lib/utils.php';
$captchaText = generateCaptcha();

$pageTitle = '用户登录';
include 'templates/header.php';
?>

<div class="container mt-5 mb-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-lg">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0"><i class="fas fa-sign-in-alt me-2"></i>用户登录</h4>
                </div>
                <div class="card-body p-4">
                    
                    <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        <?php echo htmlspecialchars($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i>
                        <?php echo htmlspecialchars($success); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="login.php">
                        <div class="mb-3">
                            <label for="student_id" class="form-label">
                                <i class="fas fa-user-graduate me-2"></i>学号
                            </label>
                            <input type="text" class="form-control" id="student_id" name="student_id" 
                                   value="<?php echo htmlspecialchars($_POST['student_id'] ?? ''); ?>" 
                                   required placeholder="请输入学号">
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label">
                                <i class="fas fa-lock me-2"></i>密码
                            </label>
                            <input type="password" class="form-control" id="password" name="password" 
                                   required placeholder="请输入密码">
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label">
                                <i class="fas fa-shield-alt me-2"></i>验证码
                            </label>
                            <div class="row g-2">
                                <div class="col-7">
                                    <input type="text" class="form-control" name="captcha" 
                                           required placeholder="请输入验证码">
                                </div>
                                <div class="col-5">
                                    <div class="captcha-container text-center p-2 border rounded">
                                        <span class="captcha-code"><?php echo $captchaText; ?></span>
                                        <button type="button" class="btn btn-link btn-sm" 
                                                onclick="refreshCaptcha()" title="刷新验证码">
                                            <i class="fas fa-redo"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-grid mb-3">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-sign-in-alt me-2"></i>登录
                            </button>
                        </div>
                        
                        <div class="text-center">
                            <p class="mb-2">
                                还没有账号？<a href="register.php">立即注册</a>
                            </p>
                            <p class="mb-0">
                                <a href="forgot_password.php">忘记密码？</a>
                            </p>
                        </div>
                    </form>
                </div>
            </div>
            
            <div class="text-center mt-4">
                <p class="text-muted">
                    <small>
                        测试账号：admin / 123456<br>
                        或使用学号：20230001 / 123456
                    </small>
                </p>
            </div>
        </div>
    </div>
</div>

<script>
function refreshCaptcha() {
    // 这里应该通过AJAX刷新验证码
    // 暂时使用页面刷新
    window.location.reload();
}
</script>

<?php include 'templates/footer.php'; ?>