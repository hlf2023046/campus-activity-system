<?php
require_once 'config/database.php';
require_once 'lib/db.php';

echo "<h1>初始化测试数据</h1>";

try {
    $db = Database::getInstance();
    
    // 1. 创建测试用户
    echo "<h3>创建测试用户...</h3>";
    $users = [
        [
            'student_id' => 'admin',
            'name' => '管理员',
            'college' => '计算机学院',
            'password' => password_hash('123456', PASSWORD_DEFAULT),
            'email' => 'admin@example.com',
            'phone' => '13800138000',
            'status' => 1
        ],
        [
            'student_id' => '20230001',
            'name' => '张三',
            'college' => '计算机学院',
            'password' => password_hash('123456', PASSWORD_DEFAULT),
            'email' => 'zhangsan@example.com',
            'phone' => '13800138001',
            'status' => 1
        ],
        [
            'student_id' => '20230002',
            'name' => '李四',
            'college' => '电子信息学院',
            'password' => password_hash('123456', PASSWORD_DEFAULT),
            'email' => 'lisi@example.com',
            'phone' => '13800138002',
            'status' => 1
        ]
    ];
    
    foreach ($users as $user) {
        try {
            $db->insert('users', $user);
            echo "<p style='color:green;'>✓ 创建用户: {$user['name']} ({$user['student_id']})</p>";
        } catch (Exception $e) {
            echo "<p style='color:orange;'>⚠ 用户已存在: {$user['student_id']}</p>";
        }
    }
    
    // 2. 创建测试活动
    echo "<h3>创建测试活动...</h3>";
    $activities = [
        [
            'title' => '校园科技创新大赛',
            'description' => '面向全校学生的科技创新比赛，涵盖人工智能、物联网、大数据等多个领域，获奖者将获得丰厚奖金和实习机会。',
            'content' => '详细的活动内容...',
            'category_id' => 1,
            'organizer' => '计算机学院',
            'college' => '计算机学院',
            'location' => '创新大楼报告厅',
            'activity_date' => date('Y-m-d', strtotime('+30 days')),
            'activity_time' => '14:00:00',
            'registration_start' => date('Y-m-d H:i:s'),
            'registration_end' => date('Y-m-d H:i:s', strtotime('+20 days')),
            'capacity' => 200,
            'registered' => 156,
            'status' => 1,
            'cover_image' => '',
            'created_by' => 1
        ],
        [
            'title' => '校园歌手大赛决赛',
            'description' => '经过初赛、复赛的激烈角逐，最终10名选手进入决赛，争夺校园歌王的荣誉。欢迎各位同学前来观看。',
            'content' => '详细的活动内容...',
            'category_id' => 2,
            'organizer' => '艺术学院',
            'college' => '艺术学院',
            'location' => '学生活动中心',
            'activity_date' => date('Y-m-d', strtotime('+15 days')),
            'activity_time' => '19:00:00',
            'registration_start' => date('Y-m-d H:i:s'),
            'registration_end' => date('Y-m-d H:i:s', strtotime('+10 days')),
            'capacity' => 500,
            'registered' => 487,
            'status' => 1,
            'cover_image' => '',
            'created_by' => 1
        ]
    ];
    
    foreach ($activities as $activity) {
        $db->insert('activities', $activity);
        echo "<p style='color:green;'>✓ 创建活动: {$activity['title']}</p>";
    }
    
    // 3. 创建报名记录
    echo "<h3>创建测试报名记录...</h3>";
    for ($i = 1; $i <= 3; $i++) {
        $registration = [
            'activity_id' => 1,
            'user_id' => $i,
            'student_id' => "2023000{$i}",
            'name' => ['管理员', '张三', '李四'][$i-1],
            'college' => '计算机学院',
            'phone' => "1380013800{$i}",
            'email' => "user{$i}@example.com",
            'status' => 1,
            'ip_address' => '127.0.0.1',
            'user_agent' => '测试用户'
        ];
        
        try {
            $db->insert('registrations', $registration);
            echo "<p style='color:green;'>✓ 创建报名: {$registration['name']} → {$activity['title']}</p>";
        } catch (Exception $e) {
            echo "<p style='color:orange;'>⚠ 报名记录已存在</p>";
        }
    }
    
    echo "<h2 style='color:green;'>✅ 数据初始化完成！</h2>";
    echo "<p><a href='index.php'>前往首页</a> | <a href='login.php'>前往登录</a></p>";
    
} catch (Exception $e) {
    echo "<h2 style='color:red;'>❌ 初始化失败</h2>";
    echo "<p>错误信息: " . $e->getMessage() . "</p>";
    echo "<p>请确保数据库已创建，表结构已导入。</p>";
}
?>