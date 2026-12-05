-- VIP会员系统数据表
-- 表前缀: ba_site_

-- VIP会员表
CREATE TABLE IF NOT EXISTS `ba_site_vip` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `name` varchar(50) NOT NULL DEFAULT '' COMMENT 'VIP名称',
  `original_price` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '原价',
  `price` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '价格',
  `discount` decimal(5,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '折扣(0.00-1.00,如0.8表示8折)',
  `duration` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '时长(天数)',
  `status` varchar(30) NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `weigh` int(10) NOT NULL DEFAULT '0' COMMENT '权重(排序)',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `status` (`status`),
  KEY `weigh` (`weigh`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='VIP会员表';

-- 会员权益表
CREATE TABLE IF NOT EXISTS `ba_site_vip_benefit` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `name` varchar(50) NOT NULL DEFAULT '' COMMENT '权益名称',
  `image` varchar(255) NOT NULL DEFAULT '' COMMENT '图片',
  `description` text COMMENT '描述',
  `status` varchar(30) NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `weigh` int(10) NOT NULL DEFAULT '0' COMMENT '权重(排序)',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `status` (`status`),
  KEY `weigh` (`weigh`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='会员权益表';

-- 用户VIP记录表
-- 说明:一个用户只能有一条active状态的VIP记录,如果用户已有VIP再购买,则叠加时长(在现有到期时间基础上延长)
-- 业务逻辑:购买时检查是否有active记录,如果有则更新expire_time,如果没有则创建新记录
CREATE TABLE IF NOT EXISTS `ba_site_user_vip` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '用户ID',
  `vip_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT 'VIP ID(当前生效的VIP类型)',
  `start_time` bigint(16) unsigned DEFAULT NULL COMMENT '开始时间(首次开通时间)',
  `expire_time` bigint(16) unsigned DEFAULT NULL COMMENT '到期时间',
  `status` varchar(30) NOT NULL DEFAULT 'active' COMMENT '状态:active=有效,expired=已过期,cancelled=已取消',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_active` (`user_id`,`status`),
  KEY `user_id` (`user_id`),
  KEY `vip_id` (`vip_id`),
  KEY `status` (`status`),
  KEY `expire_time` (`expire_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户VIP记录表';

-- 用户VIP订单表
CREATE TABLE IF NOT EXISTS `ba_site_user_vip_order` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `order_no` varchar(50) NOT NULL DEFAULT '' COMMENT '订单号',
  `user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '用户ID',
  `vip_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT 'VIP ID',
  `original_price` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '原价',
  `price` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '实付价格',
  `discount` decimal(5,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '折扣',
  `pay_type` varchar(30) NOT NULL DEFAULT '' COMMENT '支付方式:alipay=支付宝,wechat=微信,balance=余额',
  `pay_status` varchar(30) NOT NULL DEFAULT 'pending' COMMENT '支付状态:pending=待支付,paid=已支付,cancelled=已取消',
  `pay_time` bigint(16) unsigned DEFAULT NULL COMMENT '支付时间',
  `start_time` bigint(16) unsigned DEFAULT NULL COMMENT '开通时间(该订单对应的VIP开通时间)',
  `expire_time` bigint(16) unsigned DEFAULT NULL COMMENT '到期时间(该订单对应的VIP到期时间)',
  `remark` varchar(255) NOT NULL DEFAULT '' COMMENT '备注',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `order_no` (`order_no`),
  KEY `user_id` (`user_id`),
  KEY `vip_id` (`vip_id`),
  KEY `pay_status` (`pay_status`),
  KEY `create_time` (`create_time`),
  KEY `expire_time` (`expire_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户VIP订单表';

-- 插入菜单权限数据
SET @nowTime = UNIX_TIMESTAMP();

-- 1. VIP管理目录
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2600, 0, 'menu_dir', 'VIP管理', 'vip', 'vip', 'el-icon-Star', 70, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 2. VIP会员管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2601, 2600, 'menu', 'VIP会员管理', 'vip/index', 'vip/index', 'el-icon-Star', 'tab', '/src/views/backend/vip/vip/index.vue', 1, 99, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- VIP会员管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2602, 2601, 'button', '查看', 'vip/index', @nowTime, @nowTime),
(2603, 2601, 'button', '添加', 'vip/index/add', @nowTime, @nowTime),
(2604, 2601, 'button', '编辑', 'vip/index/edit', @nowTime, @nowTime),
(2605, 2601, 'button', '删除', 'vip/index/del', @nowTime, @nowTime),
(2606, 2601, 'button', '快速排序', 'vip/index/sortable', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 3. 会员权益管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2606, 2600, 'menu', '会员权益管理', 'vip/benefit', 'vip/benefit', 'el-icon-Gift', 'tab', '/src/views/backend/vip/benefit/index.vue', 1, 98, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 会员权益管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2607, 2606, 'button', '查看', 'vip/benefit/index', @nowTime, @nowTime),
(2608, 2606, 'button', '添加', 'vip/benefit/add', @nowTime, @nowTime),
(2609, 2606, 'button', '编辑', 'vip/benefit/edit', @nowTime, @nowTime),
(2610, 2606, 'button', '删除', 'vip/benefit/del', @nowTime, @nowTime),
(2611, 2606, 'button', '快速排序', 'vip/benefit/sortable', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 4. VIP订单管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2612, 2600, 'menu', 'VIP订单管理', 'vip/order', 'vip/order', 'el-icon-Document', 'tab', '/src/views/backend/vip/order/index.vue', 1, 97, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- VIP订单管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2613, 2612, 'button', '查看', 'vip/order/index', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;
