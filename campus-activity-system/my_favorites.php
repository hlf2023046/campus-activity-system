<?php
session_start();
$pageTitle = '页面标题';
include 'templates/header.php';
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h1 class="card-title">页面建设中...</h1>
                    <p class="card-text">此页面正在开发中，敬请期待。</p>
                    <a href="index.php" class="btn btn-primary">返回首页</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'templates/footer.php'; ?>