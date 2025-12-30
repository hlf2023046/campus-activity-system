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

// 处理注册表单提交
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $studentId = $_POST['student_id'] ?? '';
    $name = $_POST['name'] ?? '';
    $college = $_POST['college'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $captcha = $_POST['captcha'] ?? '';
    
    // 验证码检查
    if (empty($_SESSION['captcha']) || strtolower($captcha) !== strtolower($_SESSION['captcha'])) {
        $error = '验证码错误';
    } else {
        // 清除验证码
        unset($_SESSION['captcha']);
        
        // 验证输入
        if (empty($studentId) || empty($name) || empty($college) || empty($password)) {
            $error = '必填项不能为空';
        } elseif (!preg_match('/^\d{8,12}$/', $studentId)) {
            $error = '学号格式不正确（8-12位数字）';
        } elseif (!preg_match('/^[\x{4e00}-\x{9fa5}]{2,10}$/u', $name)) {
            $error = '姓名格式不正确（2-10个汉字）';
        } elseif (strlen($password) < 6) {
            $error = '密码长度至少6位';
        } elseif ($password !== $confirmPassword) {
            $error = '两次输入的密码不一致';
        } elseif (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = '邮箱格式不正确';
        } elseif (!empty($phone) && !preg_match('/^1[3-9]\d{9}$/', $phone)) {
            $error = '手机号格式不正确';
        } else {
            $auth = new Auth();
            $result = $auth->register([
                'student_id' => $studentId,
                'name' => $name,
                'college' => $college,
                'email' => $email,
                'phone' => $phone,
                'password' => $password
            ]);
            
            if ($result['success']) {
                // 注册成功，自动登录
                $loginResult = $auth->login($studentId, $password);
                if ($loginResult['success']) {
                    header('Location: index.php');
                    exit;
                } else {
                    $success = '注册成功！请登录';
                    header('Location: login.php?registered=1');
                    exit;
                }
            } else {
                $error = $result['message'];
            }
        }
    }
}

// 生成验证码
require_once 'lib/utils.php';
$captchaText = generateCaptcha();

$pageTitle = '用户注册';
include 'templates/header.php';
?>

<div class="container mt-5 mb-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-7">
            <div class="card shadow-lg">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0"><i class="fas fa-user-plus me-2"></i>用户注册</h4>
                </div>
                <div class="card-body p-4">
                    
                    <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        <?php echo htmlspecialchars($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (isset($_GET['registered'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i>
                        注册成功！请登录
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="register.php">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="student_id" class="form-label">
                                        <i class="fas fa-id-card me-2"></i>学号 <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" class="form-control" id="student_id" name="student_id" 
                                           value="<?php echo htmlspecialchars($_POST['student_id'] ?? ''); ?>" 
                                           required placeholder="请输入学号（8-12位数字）">
                                    <div class="form-text">例如：20230001</div>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="name" class="form-label">
                                        <i class="fas fa-user me-2"></i>姓名 <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" class="form-control" id="name" name="name" 
                                           value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" 
                                           required placeholder="请输入真实姓名">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="college" class="form-label">
                                        <i class="fas fa-university me-2"></i>学院 <span class="text-danger">*</span>
                                    </label>
                                    <select class="form-select" id="college" name="college" required>
                                        <option value="">请选择学院</option>
                                        <option value="计算机学院" <?php echo ($_POST['college'] ?? '') == '计算机学院' ? 'selected' : ''; ?>>计算机学院</option>
                                        <option value="电子信息学院" <?php echo ($_POST['college'] ?? '') == '电子信息学院' ? 'selected' : ''; ?>>电子信息学院</option>
                                        <option value="机械工程学院" <?php echo ($_POST['college'] ?? '') == '机械工程学院' ? 'selected' : ''; ?>>机械工程学院</option>
                                        <option value="土木建筑学院" <?php echo ($_POST['college'] ?? '') == '土木建筑学院' ? 'selected' : ''; ?>>土木建筑学院</option>
                                        <option value="经济管理学院" <?php echo ($_POST['college'] ?? '') == '经济管理学院' ? 'selected' : ''; ?>>经济管理学院</option>
                                        <option value="艺术学院" <?php echo ($_POST['college'] ?? '') == '艺术学院' ? 'selected' : ''; ?>>艺术学院</option>
                                        <option value="外国语学院" <?php echo ($_POST['college'] ?? '') == '外国语学院' ? 'selected' : ''; ?>>外国语学院</option>
                                        <option value="其他" <?php echo ($_POST['college'] ?? '') == '其他' ? 'selected' : ''; ?>>其他</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="phone" class="form-label">
                                        <i class="fas fa-phone me-2"></i>手机号
                                    </label>
                                    <input type="tel" class="form-control" id="phone" name="phone" 
                                           value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" 
                                           placeholder="请输入手机号">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label">
                                <i class="fas fa-envelope me-2"></i>电子邮箱
                            </label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" 
                                   placeholder="请输入邮箱">
                        </div>
                        
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="password" class="form-label">
                                        <i class="fas fa-key me-2"></i>密码 <span class="text-danger">*</span>
                                    </label>
                                    <input type="password" class="form-control" id="password" name="password" 
                                           required placeholder="至少6位字符">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="confirm_password" class="form-label">
                                        <i class="fas fa-key me-2"></i>确认密码 <span class="text-danger">*</span>
                                    </label>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                                           required placeholder="请再次输入密码">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label">
                                <i class="fas fa-shield-alt me-2"></i>验证码 <span class="text-danger">*</span>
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
                        
                        <div class="mb-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="agree_terms" name="agree_terms" required>
                                <label class="form-check-label" for="agree_terms">
                                    我已阅读并同意 <a href="terms.php" target="_blank">《用户服务协议》</a> 和 <a href="privacy.php" target="_blank">《隐私政策》</a>
                                </label>
                            </div>
                        </div>
                        
                        <div class="d-grid mb-3">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-user-plus me-2"></i>立即注册
                            </button>
                        </div>
                        
                        <div class="text-center">
                            <p class="mb-0">
                                已有账号？<a href="login.php">立即登录</a>
                            </p>
                        </div>
                    </form>
                </div>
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

// 实时验证密码强度
document.getElementById('password').addEventListener('input', function() {
    const password = this.value;
    const strength = checkPasswordStrength(password);
    const indicator = document.getElementById('password-strength');
    
    if (!indicator) {
        const div = document.createElement('div');
        div.id = 'password-strength';
        div.className = 'mt-1';
        this.parentNode.appendChild(div);
    }
    
    document.getElementById('password-strength').innerHTML = strength;
});

function checkPasswordStrength(password) {
    if (password.length === 0) return '';
    
    let strength = 0;
    let color = '';
    let text = '';
    
    // 长度检查
    if (password.length >= 8) strength++;
    if (password.length >= 12) strength++;
    
    // 复杂度检查
    if (/[a-z]/.test(password)) strength++;
    if (/[A-Z]/.test(password)) strength++;
    if (/[0-9]/.test(password)) strength++;
    if (/[^a-zA-Z0-9]/.test(password)) strength++;
    
    if (strength <= 2) {
        color = 'danger';
        text = '弱';
    } else if (strength <= 4) {
        color = 'warning';
        text = '中';
    } else {
        color = 'success';
        text = '强';
    }
    
    return `<span class="badge bg-${color}">密码强度：${text}</span>`;
}
</script>

<?php include 'templates/footer.php'; ?>