<?php
echo "<h1>校园活动报名系统 - 页面安装脚本</h1>";

$pages = [
    'activities.php' => '活动列表页',
    'activity.php' => '活动详情页',
    'my_registrations.php' => '我的报名页',
    'profile.php' => '个人资料页',
    'admin.php' => '管理后台',
    'about.php' => '关于我们',
    'contact.php' => '联系我们',
    'help.php' => '帮助中心',
    'terms.php' => '服务条款',
    'privacy.php' => '隐私政策',
    'my_favorites.php' => '我的收藏',
    'my_messages.php' => '我的消息',
    'change_password.php' => '修改密码'
];

$apiFiles = [
    'api/cancel_registration.php' => '取消报名API',
    'api/attendance.php' => '确认参加API',
    'api/favorite.php' => '收藏API',
    'api/register_confirm.php' => '报名确认API'
];

echo "<h3>创建页面文件...</h3>";

foreach ($pages as $file => $desc) {
    $filePath = __DIR__ . '/' . $file;
    if (!file_exists($filePath)) {
        $content = "<?php
session_start();
\$pageTitle = '$desc';
include 'templates/header.php';
?>

<div class=\"container mt-4\">
    <div class=\"row\">
        <div class=\"col-12\">
            <div class=\"card shadow-sm\">
                <div class=\"card-body\">
                    <h1 class=\"card-title\">$desc</h1>
                    <p class=\"card-text\">此页面正在开发中，敬请期待。</p>
                    <a href=\"index.php\" class=\"btn btn-primary\">返回首页</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'templates/footer.php'; ?>";
        
        file_put_contents($filePath, $content);
        echo "<p style='color:green'>✅ 创建文件: $file</p>";
    } else {
        echo "<p style='color:blue'>ℹ 文件已存在: $file</p>";
    }
}

echo "<h3>创建API文件...</h3>";

foreach ($apiFiles as $file => $desc) {
    $dir = dirname(__DIR__ . '/' . $file);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    
    $filePath = __DIR__ . '/' . $file;
    if (!file_exists($filePath)) {
        $content = "<?php
header('Content-Type: application/json');
echo json_encode(['success' => false, 'message' => 'API正在开发中']);
?>";
        
        file_put_contents($filePath, $content);
        echo "<p style='color:green'>✅ 创建API: $file</p>";
    } else {
        echo "<p style='color:blue'>ℹ API已存在: $file</p>";
    }
}

echo "<h2 style='color:green'>✅ 页面安装完成！</h2>";
echo "<p><a href='index.php'>返回首页</a></p>";
?>