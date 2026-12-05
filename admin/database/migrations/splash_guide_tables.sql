-- 启动页/引导页数据表
-- 表前缀: ba_site_

-- 启动页/引导页管理表
CREATE TABLE IF NOT EXISTS `ba_site_splash_guide` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `type` varchar(20) NOT NULL DEFAULT 'splash' COMMENT '类型:splash=启动页,guide=引导页',
  `title` varchar(100) NOT NULL DEFAULT '' COMMENT '标题',
  `image` varchar(255) NOT NULL DEFAULT '' COMMENT '图片',
  `weigh` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '排序',
  `duration` int(10) unsigned NOT NULL DEFAULT '3' COMMENT '显示时长(秒)',
  `platform` varchar(20) NOT NULL DEFAULT 'all' COMMENT '平台:all=全部,ios=iOS,android=Android',
  `status` varchar(30) NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `type` (`type`),
  KEY `status` (`status`),
  KEY `platform` (`platform`),
  KEY `weigh` (`weigh`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='启动页/引导页管理表';

-- 插入菜单权限数据
SET @nowTime = UNIX_TIMESTAMP();

-- 1. 启动页/引导页管理目录
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2000, 0, 'menu_dir', '启动页/引导页', 'splash/guide', 'splash/guide', 'el-icon-Picture', 70, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 2. 启动页/引导页管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2001, 2000, 'menu', '启动页/引导页管理', 'splash/guide/index', 'splash/guide/index', 'el-icon-Picture', 'tab', '/src/views/backend/splash/guide/index.vue', 1, 99, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 启动页/引导页管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2002, 2001, 'button', '查看', 'splash/guide/index', @nowTime, @nowTime),
(2003, 2001, 'button', '添加', 'splash/guide/index/add', @nowTime, @nowTime),
(2004, 2001, 'button', '编辑', 'splash/guide/index/edit', @nowTime, @nowTime),
(2005, 2001, 'button', '删除', 'splash/guide/index/del', @nowTime, @nowTime),
(2006, 2001, 'button', '快速排序', 'splash/guide/index/sortable', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;
