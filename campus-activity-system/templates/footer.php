    <!-- 页脚 -->
    <footer class="bg-dark text-white mt-5">
        <div class="container py-5">
            <div class="row">
                <div class="col-md-4 mb-4">
                    <h5 class="mb-3"><i class="fas fa-calendar-alt me-2"></i><?php echo SITE_NAME; ?></h5>
                    <p class="text-muted">一站式校园活动报名管理平台，为师生提供便捷的活动报名服务。</p>
                </div>
                <div class="col-md-2 mb-4">
                    <h6 class="mb-3">快速链接</h6>
                    <ul class="list-unstyled">
                        <li><a href="/" class="text-muted text-decoration-none">首页</a></li>
                        <li><a href="/activities.php" class="text-muted text-decoration-none">活动列表</a></li>
                        <li><a href="/about.php" class="text-muted text-decoration-none">关于我们</a></li>
                        <li><a href="/contact.php" class="text-muted text-decoration-none">联系我们</a></li>
                    </ul>
                </div>
                <div class="col-md-3 mb-4">
                    <h6 class="mb-3">活动分类</h6>
                    <ul class="list-unstyled">
                        <li><a href="/?category=1" class="text-muted text-decoration-none">学术讲座</a></li>
                        <li><a href="/?category=2" class="text-muted text-decoration-none">文艺演出</a></li>
                        <li><a href="/?category=3" class="text-muted text-decoration-none">体育竞赛</a></li>
                        <li><a href="/?category=4" class="text-muted text-decoration-none">社团活动</a></li>
                    </ul>
                </div>
                <div class="col-md-3 mb-4">
                    <h6 class="mb-3">技术支持</h6>
                    <ul class="list-unstyled">
                        <li><a href="/help.php" class="text-muted text-decoration-none">使用帮助</a></li>
                        <li><a href="/api/docs.php" class="text-muted text-decoration-none">API文档</a></li>
                        <li><a href="/feedback.php" class="text-muted text-decoration-none">意见反馈</a></li>
                    </ul>
                </div>
            </div>
            <hr class="bg-secondary">
            <div class="row">
                <div class="col-md-6">
                    <p class="text-muted mb-0">© 2023 <?php echo SITE_NAME; ?> - 高并发Web系统架构设计与性能优化方案</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="text-muted mb-0">系统版本：v1.0.0 | 当前时间：<?php echo date('Y-m-d H:i:s'); ?></p>
                </div>
            </div>
        </div>
    </footer>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- 自定义JS -->
    <script src="/static/js/main.js"></script>
    
    <script>
    // 全局配置
    const API_BASE_URL = '/api';
    const SITE_NAME = '<?php echo SITE_NAME; ?>';
    
    // 通用AJAX请求函数
    function apiRequest(endpoint, method = 'GET', data = null) {
        const url = API_BASE_URL + endpoint;
        const options = {
            method: method,
            headers: {
                'Content-Type': 'application/json',
            },
            credentials: 'same-origin'
        };
        
        if (data && (method === 'POST' || method === 'PUT')) {
            options.body = JSON.stringify(data);
        }
        
        return fetch(url, options)
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.json();
            })
            .catch(error => {
                console.error('API请求失败:', error);
                throw error;
            });
    }
    
    // 显示消息
    function showMessage(message, type = 'info') {
        const alertClass = {
            'success': 'alert-success',
            'error': 'alert-danger',
            'warning': 'alert-warning',
            'info': 'alert-info'
        }[type] || 'alert-info';
        
        const alertHtml = `
            <div class="alert ${alertClass} alert-dismissible fade show" role="alert">
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
        
        // 在页面顶部显示消息
        const container = document.getElementById('message-container') || createMessageContainer();
        container.innerHTML = alertHtml;
        
        // 5秒后自动消失
        setTimeout(() => {
            const alert = container.querySelector('.alert');
            if (alert) {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            }
        }, 5000);
    }
    
    function createMessageContainer() {
        const container = document.createElement('div');
        container.id = 'message-container';
        container.className = 'container mt-3';
        document.body.insertBefore(container, document.body.firstChild);
        return container;
    }
    
    // 刷新验证码
    function refreshCaptcha() {
        fetch('/api/captcha.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('captchaImage').src = data.data.image;
                    document.getElementById('captchaText').textContent = data.data.text;
                }
            });
    }
    
    // 报名功能
    function registerForActivity(activityId) {
        if (!confirm('确定要报名此活动吗？')) {
            return;
        }
        
        // 显示验证码弹窗
        $('#captchaModal').modal('show');
        
        // 设置活动ID
        document.getElementById('captchaActivityId').value = activityId;
        
        // 刷新验证码
        refreshCaptcha();
    }
    
    // 提交报名
    function submitRegistration() {
        const activityId = document.getElementById('captchaActivityId').value;
        const captcha = document.getElementById('captchaInput').value;
        
        if (!captcha) {
            showMessage('请输入验证码', 'error');
            return;
        }
        
        const button = document.getElementById('submitRegistrationBtn');
        const originalText = button.innerHTML;
        button.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>处理中...';
        button.disabled = true;
        
        apiRequest('/registration/create.php', 'POST', {
            activity_id: activityId,
            captcha: captcha
        })
        .then(data => {
            if (data.success) {
                showMessage('报名成功！', 'success');
                $('#captchaModal').modal('hide');
                // 更新页面状态
                updateActivityStatus(activityId);
            } else {
                showMessage(data.message, 'error');
                refreshCaptcha();
            }
        })
        .catch(error => {
            showMessage('报名失败，请稍后重试', 'error');
            console.error('报名错误:', error);
        })
        .finally(() => {
            button.innerHTML = originalText;
            button.disabled = false;
            document.getElementById('captchaInput').value = '';
        });
    }
    
    // 更新活动状态
    function updateActivityStatus(activityId) {
        // 重新加载活动列表或更新单个活动状态
        const btn = document.querySelector(`button[data-activity-id="${activityId}"]`);
        if (btn) {
            btn.innerHTML = '<i class="fas fa-check me-1"></i>已报名';
            btn.className = 'btn btn-secondary';
            btn.disabled = true;
        }
    }
    
    // 页面加载完成
    $(document).ready(function() {
        // 初始化工具提示
        $('[data-bs-toggle="tooltip"]').tooltip();
        
        // 初始化弹出框
        $('[data-bs-toggle="popover"]').popover();
        
        // 自动消失的警告框
        $('.alert-auto-dismiss').delay(3000).fadeOut('slow');
    });
    </script>
</body>
</html>