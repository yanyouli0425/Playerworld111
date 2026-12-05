-- 商家端数据表
-- 商家表
CREATE TABLE IF NOT EXISTS `ba_site_merchant` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `username` varchar(20) NOT NULL DEFAULT '' COMMENT '用户名',
  `nickname` varchar(50) NOT NULL DEFAULT '' COMMENT '昵称',
  `avatar` varchar(255) NOT NULL DEFAULT '' COMMENT '头像',
  `email` varchar(50) NOT NULL DEFAULT '' COMMENT '邮箱',
  `mobile` varchar(11) NOT NULL DEFAULT '' COMMENT '手机',
  `login_failure` tinyint(3) unsigned NOT NULL DEFAULT '0' COMMENT '登录失败次数',
  `last_login_time` bigint(16) unsigned DEFAULT NULL COMMENT '上次登录时间',
  `last_login_ip` varchar(50) NOT NULL DEFAULT '' COMMENT '上次登录IP',
  `password` varchar(255) NOT NULL DEFAULT '' COMMENT '密码',
  `salt` varchar(30) NOT NULL DEFAULT '' COMMENT '密码盐',
  `motto` varchar(255) NOT NULL DEFAULT '' COMMENT '签名',
  `status` varchar(30) NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `createtime` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `updatetime` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='商家表';

-- 商家分组表
CREATE TABLE IF NOT EXISTS `ba_site_merchant_group` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `pid` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '上级分组',
  `name` varchar(100) NOT NULL DEFAULT '' COMMENT '组名',
  `rules` text COMMENT '权限规则ID',
  `status` enum('0','1') NOT NULL DEFAULT '1' COMMENT '状态:0=禁用,1=启用',
  `updatetime` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  `createtime` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='商家分组表';

-- 商家分组映射表
CREATE TABLE IF NOT EXISTS `ba_site_merchant_group_access` (
  `uid` int(10) unsigned NOT NULL COMMENT '商家ID',
  `group_id` int(10) unsigned NOT NULL COMMENT '分组ID',
  KEY `uid` (`uid`),
  KEY `group_id` (`group_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='商家分组映射表';

-- 商家权限规则表
CREATE TABLE IF NOT EXISTS `ba_site_merchant_rule` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `pid` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '上级菜单',
  `type` enum('menu_dir','menu','button') NOT NULL DEFAULT 'menu' COMMENT '类型:menu_dir=菜单目录,menu=菜单项,button=页面按钮',
  `title` varchar(50) NOT NULL DEFAULT '' COMMENT '标题',
  `name` varchar(50) NOT NULL DEFAULT '' COMMENT '规则名称',
  `path` varchar(100) NOT NULL DEFAULT '' COMMENT '路由路径',
  `icon` varchar(50) NOT NULL DEFAULT '' COMMENT '图标',
  `menu_type` enum('tab','link','iframe') DEFAULT NULL COMMENT '菜单类型:tab=选项卡,link=链接,iframe=Iframe',
  `url` varchar(255) NOT NULL DEFAULT '' COMMENT 'Url',
  `component` varchar(100) NOT NULL DEFAULT '' COMMENT '组件路径',
  `keepalive` tinyint(3) unsigned NOT NULL DEFAULT '0' COMMENT '缓存:0=关闭,1=开启',
  `extend` enum('none','add_rules_only','add_menu_only') NOT NULL DEFAULT 'none' COMMENT '扩展属性:none=无,add_rules_only=只添加为路由,add_menu_only=只添加为菜单',
  `remark` varchar(255) NOT NULL DEFAULT '' COMMENT '备注',
  `weigh` int(10) NOT NULL DEFAULT '0' COMMENT '权重',
  `status` enum('0','1') NOT NULL DEFAULT '1' COMMENT '状态:0=禁用,1=启用',
  `updatetime` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  `createtime` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  PRIMARY KEY (`id`),
  KEY `pid` (`pid`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='商家权限规则表';

-- 商家日志表
CREATE TABLE IF NOT EXISTS `ba_site_merchant_log` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `merchant_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '商家ID',
  `username` varchar(20) NOT NULL DEFAULT '' COMMENT '商家用户名',
  `url` varchar(1500) NOT NULL DEFAULT '' COMMENT '操作Url',
  `title` varchar(100) NOT NULL DEFAULT '' COMMENT '日志标题',
  `data` longtext COMMENT '请求数据',
  `ip` varchar(50) NOT NULL DEFAULT '' COMMENT 'IP',
  `useragent` varchar(255) NOT NULL DEFAULT '' COMMENT 'User-Agent',
  `createtime` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='商家日志表';

-- ============================================
-- 初始数据
-- ============================================
SET @nowTime = UNIX_TIMESTAMP();

-- 商家分组数据（超级管理组）
INSERT INTO `ba_site_merchant_group` (`id`, `pid`, `name`, `rules`, `status`, `updatetime`, `createtime`) VALUES
(1, 0, '超级管理组', '*', 1, @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 商家账号数据（默认密码：123456，首次登录后请修改密码）
-- 注意：password字段存储的是password_hash('123456', PASSWORD_DEFAULT)的结果
-- 如果密码验证失败，请使用以下SQL重置密码（将YOUR_NEW_PASSWORD_HASH替换为实际hash值）：
-- UPDATE `ba_site_merchant` SET `password` = 'YOUR_NEW_PASSWORD_HASH', `salt` = '' WHERE `id` = 1;
INSERT INTO `ba_site_merchant` (`id`, `username`, `nickname`, `email`, `mobile`, `password`, `salt`, `status`, `createtime`, `updatetime`) VALUES
(1, 'merchant', '商家管理员', 'merchant@buildadmin.com', '18888888888', '$2y$10$xwtT16kvOEijulO9AJJaxuMOVHew1yFKIUWHFjvqiFPG/Yl3yYDQq', '', 'enable', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;
-- 说明：上面的密码hash是'123456'的hash值，默认密码为：123456

-- 商家与分组关联数据
INSERT INTO `ba_site_merchant_group_access` (`uid`, `group_id`) VALUES
(1, 1)
ON DUPLICATE KEY UPDATE `uid`=`uid`;
