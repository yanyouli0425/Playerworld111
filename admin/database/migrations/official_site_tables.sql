-- 官网管理模块业务表

CREATE TABLE IF NOT EXISTS `ba_site_official_activity` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `title` varchar(120) NOT NULL DEFAULT '' COMMENT '标题',
  `image` varchar(255) NOT NULL DEFAULT '' COMMENT '图片',
  `start_time` bigint(16) unsigned DEFAULT NULL COMMENT '开始时间',
  `end_time` bigint(16) unsigned DEFAULT NULL COMMENT '结束时间',
  `content` longtext COMMENT '内容(HTML)',
  `status` enum('enable','disable') NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `weigh` int(10) NOT NULL DEFAULT '0' COMMENT '权重',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`),
  KEY `idx_weigh` (`weigh`),
  KEY `idx_start_time` (`start_time`),
  KEY `idx_end_time` (`end_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='官网活动表';

CREATE TABLE IF NOT EXISTS `ba_site_official_help` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `title` varchar(120) NOT NULL DEFAULT '' COMMENT '标题',
  `pdf_url` varchar(255) NOT NULL DEFAULT '' COMMENT 'PDF文件',
  `status` enum('enable','disable') NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `weigh` int(10) NOT NULL DEFAULT '0' COMMENT '权重',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`),
  KEY `idx_weigh` (`weigh`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='官网帮助中心表';

CREATE TABLE IF NOT EXISTS `ba_site_official_banner` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `type` enum('activity','help') NOT NULL DEFAULT 'activity' COMMENT '类型:activity=活动,help=帮助',
  `title` varchar(120) NOT NULL DEFAULT '' COMMENT '标题',
  `image` varchar(255) NOT NULL DEFAULT '' COMMENT '图片',
  `status` enum('enable','disable') NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `weigh` int(10) NOT NULL DEFAULT '0' COMMENT '权重',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_type` (`type`),
  KEY `idx_status` (`status`),
  KEY `idx_weigh` (`weigh`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='官网轮播图表';

CREATE TABLE IF NOT EXISTS `ba_site_official_download` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `platform` enum('ios','android','windows') NOT NULL DEFAULT 'ios' COMMENT '平台:ios=IOS,android=Android,windows=Windows',
  `url` varchar(255) NOT NULL DEFAULT '' COMMENT '下载链接',
  `status` enum('enable','disable') NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `weigh` int(10) NOT NULL DEFAULT '0' COMMENT '权重',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_platform` (`platform`),
  KEY `idx_status` (`status`),
  KEY `idx_weigh` (`weigh`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='官网下载链接表';

INSERT INTO `ba_site_official_download` (`platform`, `url`, `status`, `weigh`, `create_time`, `update_time`) VALUES
('ios', '', 'enable', 300, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('android', '', 'enable', 200, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('windows', '', 'enable', 100, UNIX_TIMESTAMP(), UNIX_TIMESTAMP())
ON DUPLICATE KEY UPDATE `platform`=`platform`;

