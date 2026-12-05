-- 首页轮播图和协议政策数据表
-- 表前缀: ba_site_

-- 轮播图表
CREATE TABLE IF NOT EXISTS `ba_site_banner` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `position` varchar(20) NOT NULL DEFAULT 'home' COMMENT '位置:home=首页轮播,product=商品轮播,game_zone=玩法专区轮播',
  `title` varchar(100) NOT NULL DEFAULT '' COMMENT '标题',
  `image` varchar(255) NOT NULL DEFAULT '' COMMENT '图片',
  `content` text COMMENT '详情内容',
  `link_type` varchar(20) NOT NULL DEFAULT 'none' COMMENT '链接类型:none=无链接,product=商品,post=帖子,merchant=商家,game=游戏,page=内部页面',
  `link_value` varchar(255) NOT NULL DEFAULT '' COMMENT '链接值(商品/帖子/商家/游戏ID或URL或内部页面路径)',
  `status` varchar(30) NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `weigh` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '排序',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `position` (`position`),
  KEY `link_type` (`link_type`),
  KEY `status` (`status`),
  KEY `weigh` (`weigh`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='轮播图表';

-- 协议政策表
CREATE TABLE IF NOT EXISTS `ba_site_agreement` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `title` varchar(100) NOT NULL DEFAULT '' COMMENT '标题',
  `content` text COMMENT '内容',
  `status` varchar(30) NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `weigh` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '排序',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `status` (`status`),
  KEY `weigh` (`weigh`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='协议政策表';

-- 插入菜单权限数据
SET @nowTime = UNIX_TIMESTAMP();

-- 1. 轮播图管理目录
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2100, 0, 'menu_dir', '轮播图管理', 'banner', 'banner', 'el-icon-Picture', 80, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 2. 轮播图管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2101, 2100, 'menu', '轮播图管理', 'banner/index', 'banner/index', 'el-icon-Picture', 'tab', '/src/views/backend/banner/index.vue', 1, 99, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 轮播图管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2102, 2101, 'button', '查看', 'banner/index', @nowTime, @nowTime),
(2103, 2101, 'button', '添加', 'banner/index/add', @nowTime, @nowTime),
(2104, 2101, 'button', '编辑', 'banner/index/edit', @nowTime, @nowTime),
(2105, 2101, 'button', '删除', 'banner/index/del', @nowTime, @nowTime),
(2106, 2101, 'button', '快速排序', 'banner/index/sortable', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 3. 协议政策管理目录
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2200, 0, 'menu_dir', '协议政策', 'agreement', 'agreement', 'el-icon-Document', 90, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 4. 协议政策管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2201, 2200, 'menu', '协议政策管理', 'agreement/index', 'agreement/index', 'el-icon-Document', 'tab', '/src/views/backend/agreement/index.vue', 1, 99, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 协议政策管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2202, 2201, 'button', '查看', 'agreement/index', @nowTime, @nowTime),
(2203, 2201, 'button', '添加', 'agreement/index/add', @nowTime, @nowTime),
(2204, 2201, 'button', '编辑', 'agreement/index/edit', @nowTime, @nowTime),
(2205, 2201, 'button', '删除', 'agreement/index/del', @nowTime, @nowTime),
(2206, 2201, 'button', '快速排序', 'agreement/index/sortable', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;
