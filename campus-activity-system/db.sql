-- 创建数据库
CREATE DATABASE IF NOT EXISTS campus_activity DEFAULT CHARSET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE campus_activity;

-- 用户表（分表准备）
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id VARCHAR(20) UNIQUE NOT NULL COMMENT '学号',
    name VARCHAR(50) NOT NULL COMMENT '姓名',
    password VARCHAR(255) NOT NULL COMMENT '密码',
    college VARCHAR(100) NOT NULL COMMENT '学院',
    email VARCHAR(100),
    phone VARCHAR(20),
    avatar VARCHAR(255) COMMENT '头像',
    status TINYINT DEFAULT 1 COMMENT '状态：1-正常，0-禁用',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_student_id (student_id),
    INDEX idx_college (college)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 活动表（按学院分表示例）
CREATE TABLE activities (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL COMMENT '活动标题',
    description TEXT COMMENT '活动描述',
    content LONGTEXT COMMENT '活动详情',
    category_id INT NOT NULL COMMENT '分类ID',
    organizer VARCHAR(100) NOT NULL COMMENT '组织单位',
    college VARCHAR(100) NOT NULL COMMENT '所属学院',
    location VARCHAR(200) NOT NULL COMMENT '活动地点',
    activity_date DATE NOT NULL COMMENT '活动日期',
    activity_time TIME NOT NULL COMMENT '活动时间',
    registration_start DATETIME NOT NULL COMMENT '报名开始时间',
    registration_end DATETIME NOT NULL COMMENT '报名结束时间',
    capacity INT DEFAULT 0 COMMENT '报名容量',
    registered INT DEFAULT 0 COMMENT '已报名人数',
    status TINYINT DEFAULT 1 COMMENT '状态：1-报名中，2-进行中，3-已结束，4-已取消',
    cover_image VARCHAR(255) COMMENT '封面图片',
    views INT DEFAULT 0 COMMENT '浏览次数',
    created_by INT NOT NULL COMMENT '创建人',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_college (college),
    INDEX idx_status (status),
    INDEX idx_date (activity_date),
    INDEX idx_registration (registration_start, registration_end)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 活动分类表
CREATE TABLE categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL COMMENT '分类名称',
    description VARCHAR(200),
    sort_order INT DEFAULT 0,
    status TINYINT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 报名表（按活动ID分表设计）
CREATE TABLE registrations (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    activity_id INT NOT NULL COMMENT '活动ID',
    user_id INT NOT NULL COMMENT '用户ID',
    student_id VARCHAR(20) NOT NULL COMMENT '学号',
    name VARCHAR(50) NOT NULL COMMENT '姓名',
    college VARCHAR(100) NOT NULL COMMENT '学院',
    phone VARCHAR(20),
    email VARCHAR(100),
    status TINYINT DEFAULT 1 COMMENT '状态：1-报名成功，2-已取消，3-已参加',
    ip_address VARCHAR(45) COMMENT '报名IP',
    user_agent TEXT COMMENT '用户代理',
    registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_activity_user (activity_id, user_id),
    INDEX idx_activity_id (activity_id),
    INDEX idx_user_id (user_id),
    INDEX idx_registered_at (registered_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 系统配置表
CREATE TABLE system_config (
    id INT PRIMARY KEY AUTO_INCREMENT,
    config_key VARCHAR(100) UNIQUE NOT NULL,
    config_value TEXT,
    description VARCHAR(200),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 缓存表（用于Redis不可用时的降级）
CREATE TABLE cache_data (
    cache_key VARCHAR(255) PRIMARY KEY,
    cache_value LONGTEXT,
    expires_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_expires_at (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 插入初始数据
INSERT INTO categories (name, description, sort_order) VALUES
('学术讲座', '各类学术报告、讲座', 1),
('文艺演出', '音乐会、话剧、舞蹈表演等', 2),
('体育竞赛', '运动会、球类比赛等', 3),
('社团活动', '学生社团组织的活动', 4),
('志愿服务', '志愿者服务活动', 5),
('就业指导', '就业招聘、职业规划讲座', 6);

INSERT INTO system_config (config_key, config_value, description) VALUES
('site_name', '校园活动报名系统', '网站名称'),
('daily_registration_limit', '5', '每人每日报名限制'),
('captcha_enabled', 'true', '是否启用验证码'),
('max_capacity_per_activity', '1000', '单活动最大容量'),
('registration_start_before_days', '30', '活动开始前多少天可报名'),
('auto_close_registration_hours', '2', '活动开始前多少小时自动截止报名');