<?php
// 数据库配置
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'campus_activity');
define('DB_USER', 'root');
define('DB_PASS', 'root');  // PHPStudy默认密码

// Redis配置（可选）
define('REDIS_HOST', '127.0.0.1');
define('REDIS_PORT', 6379);
define('REDIS_PASS', '');
define('REDIS_PREFIX', 'campus_activity:');

// 系统配置
define('SITE_NAME', '校园活动报名系统');
define('DEBUG_MODE', true);
define('TIMEZONE', 'Asia/Shanghai');

// 设置时区
date_default_timezone_set(TIMEZONE);

// 错误报告
if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}
?>