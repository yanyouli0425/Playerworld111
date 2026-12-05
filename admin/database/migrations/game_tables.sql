-- 游戏相关数据表

-- 游戏分类表
CREATE TABLE IF NOT EXISTS `ba_site_game_category` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `name` varchar(50) NOT NULL DEFAULT '' COMMENT '分类名称',
  `status` varchar(30) NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `weigh` int(10) NOT NULL DEFAULT '0' COMMENT '权重(排序)',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `status` (`status`),
  KEY `weigh` (`weigh`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='游戏分类表';

-- 游戏管理表
CREATE TABLE IF NOT EXISTS `ba_site_game` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `category_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '分类ID',
  `name` varchar(50) NOT NULL DEFAULT '' COMMENT '游戏名称',
  `icon` varchar(255) NOT NULL DEFAULT '' COMMENT '游戏图标',
  `min_price` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '最低接单价格(每小时,元)',
  `max_price` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '最高接单价格(每小时,元)',
  `price_unit` varchar(30) NOT NULL DEFAULT 'hour' COMMENT '价格单位:hour=小时,round=局数',
  `form_config` text COMMENT '表单配置(JSON格式,包含字段定义、验证规则等,示例:[{"name":"段位","type":"select","options":["青铜","白银","黄金"],"required":true}])',
  `is_hot` tinyint(1) unsigned NOT NULL DEFAULT '0' COMMENT '是否热门:0=否,1=是',
  `status` varchar(30) NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `weigh` int(10) NOT NULL DEFAULT '0' COMMENT '权重(排序)',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `category_id` (`category_id`),
  KEY `status` (`status`),
  KEY `is_hot` (`is_hot`),
  KEY `weigh` (`weigh`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='游戏管理表';

-- 商家营业游戏表
CREATE TABLE IF NOT EXISTS `ba_site_merchant_game` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `merchant_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '商家ID',
  `game_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '游戏ID',
  `status` varchar(30) NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `merchant_game` (`merchant_id`,`game_id`),
  KEY `merchant_id` (`merchant_id`),
  KEY `game_id` (`game_id`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='商家营业游戏表';

-- 插入菜单权限数据
SET @nowTime = UNIX_TIMESTAMP();

-- 1. 游戏管理目录
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2500, 0, 'menu_dir', '游戏管理', 'game', 'game', 'el-icon-Trophy', 60, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 2. 游戏分类管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2501, 2500, 'menu', '游戏分类管理', 'game/category', 'game/category', 'el-icon-Folder', 'tab', '/src/views/backend/game/category/index.vue', 1, 99, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 游戏分类管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2502, 2501, 'button', '查看', 'game/category/index', @nowTime, @nowTime),
(2503, 2501, 'button', '添加', 'game/category/add', @nowTime, @nowTime),
(2504, 2501, 'button', '编辑', 'game/category/edit', @nowTime, @nowTime),
(2505, 2501, 'button', '删除', 'game/category/del', @nowTime, @nowTime),
(2506, 2501, 'button', '快速排序', 'game/category/sortable', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 3. 游戏管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2506, 2500, 'menu', '游戏管理', 'game/index', 'game/index', 'el-icon-Trophy', 'tab', '/src/views/backend/game/game/index.vue', 1, 98, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 游戏管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2507, 2506, 'button', '查看', 'game/index', @nowTime, @nowTime),
(2508, 2506, 'button', '添加', 'game/index/add', @nowTime, @nowTime),
(2509, 2506, 'button', '编辑', 'game/index/edit', @nowTime, @nowTime),
(2510, 2506, 'button', '删除', 'game/index/del', @nowTime, @nowTime),
(2511, 2506, 'button', '快速排序', 'game/index/sortable', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;
