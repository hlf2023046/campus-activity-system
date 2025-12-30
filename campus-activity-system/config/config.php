<?php
// 应用配置
return [
    // 基础配置
    'app' => [
        'name' => '校园活动报名系统',
        'version' => '1.0.0',
        'debug' => true,
        'timezone' => 'Asia/Shanghai',
    ],
    
    // 数据库配置
    'database' => [
        'driver' => 'mysql',
        'host' => 'localhost',
        'port' => '3306',
        'database' => 'campus_activity',
        'username' => 'root',
        'password' => 'root',
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
        'prefix' => '',
    ],
    
    // 缓存配置
    'cache' => [
        'default' => 'file', // file, redis, memcached
        'stores' => [
            'file' => [
                'driver' => 'file',
                'path' => __DIR__ . '/../storage/cache',
            ],
            'redis' => [
                'driver' => 'redis',
                'host' => '127.0.0.1',
                'password' => null,
                'port' => 6379,
                'database' => 0,
            ],
        ],
        'prefix' => 'campus_',
    ],
    
    // 会话配置
    'session' => [
        'driver' => 'file',
        'lifetime' => 120,
        'expire_on_close' => false,
        'encrypt' => false,
        'cookie' => 'campus_session',
    ],
    
    // 安全配置
    'security' => [
        'csrf_protection' => true,
        'xss_protection' => true,
        'sql_injection_protection' => true,
    ],
    
    // 上传配置
    'upload' => [
        'max_size' => 2 * 1024 * 1024, // 2MB
        'allowed_types' => ['jpg', 'jpeg', 'png', 'gif'],
        'upload_path' => __DIR__ . '/../uploads/',
    ],
    
    // 分页配置
    'pagination' => [
        'per_page' => 10,
        'max_per_page' => 100,
    ],
    
    // 验证码配置
    'captcha' => [
        'width' => 120,
        'height' => 40,
        'length' => 4,
        'expire' => 300, // 5分钟
    ],
    
    // 限流配置
    'rate_limit' => [
        'registration' => [
            'limit' => 10, // 每分钟最大请求数
            'period' => 60, // 60秒
        ],
        'api' => [
            'limit' => 100,
            'period' => 60,
        ],
    ],
];
?>