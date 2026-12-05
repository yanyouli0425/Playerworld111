-- 陪玩相关数据表

-- 陪玩类型表
CREATE TABLE IF NOT EXISTS `ba_site_accompany_type` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `name` varchar(50) NOT NULL DEFAULT '' COMMENT '类型名称',
  `type_kind` varchar(30) NOT NULL DEFAULT '' COMMENT '类型标识:entertainment=娱乐陪,technical=技术陪',
  `status` varchar(30) NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `weigh` int(10) NOT NULL DEFAULT '0' COMMENT '权重',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `type_kind` (`type_kind`),
  KEY `status` (`status`),
  KEY `weigh` (`weigh`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='陪玩类型表';

-- 陪玩表(入驻信息)
CREATE TABLE IF NOT EXISTS `ba_site_accompany` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '用户ID',
  `type_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '陪玩类型ID', 
  `game_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '游戏ID',
  `default_level_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '默认陪玩等级ID(关联game_accompany_level)',
  `mobile` varchar(20) NOT NULL DEFAULT '' COMMENT '手机号',
  `email` varchar(100) NOT NULL DEFAULT '' COMMENT '邮箱',
  `birthday` bigint(16) unsigned DEFAULT NULL COMMENT '生日(时间戳)',
  `voice_auth` varchar(255) NOT NULL DEFAULT '' COMMENT '语音认证(文件URL)',
  `voice_auth_duration` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '语音认证时长(秒)',
  `real_photo` varchar(255) NOT NULL DEFAULT '' COMMENT '真人照片(文件URL)',
  `audit_status` varchar(30) NOT NULL DEFAULT 'pending' COMMENT '审核状态:pending=待审核,pass=审核通过,reject=审核拒绝',
  `audit_remark` varchar(255) NOT NULL DEFAULT '' COMMENT '审核备注',
  `audit_time` bigint(16) unsigned DEFAULT NULL COMMENT '审核时间',
  `rating` decimal(3,1) unsigned NOT NULL DEFAULT '5.0' COMMENT '评分(最高5分)',
  `order_count` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '接单量',
  `online_status` varchar(30) NOT NULL DEFAULT 'offline' COMMENT '上线状态:online=在线,offline=离线',
  `status` varchar(30) NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`),
  KEY `type_id` (`type_id`),
  KEY `game_id` (`game_id`),
  KEY `audit_status` (`audit_status`),
  KEY `online_status` (`online_status`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='陪玩表';

-- 游戏认证表(游戏认证信息,包含审核状态、表单数据等)
CREATE TABLE IF NOT EXISTS `ba_site_game_auth` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `accompany_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '陪玩ID',
  `user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '用户ID',
  `game_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '游戏ID',
  `type_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '陪玩类型ID',
  `skill_intro` text COMMENT '技能介绍',
  `form_data` text COMMENT '表单数据(JSON格式,存储陪玩填写的表单字段值,示例:{"段位":"黄金","擅长位置":"中单"})',
  `audit_status` varchar(30) NOT NULL DEFAULT 'pending' COMMENT '审核状态:pending=待审核,pass=审核通过,reject=审核拒绝',
  `audit_remark` varchar(255) NOT NULL DEFAULT '' COMMENT '审核备注',
  `audit_time` bigint(16) unsigned DEFAULT NULL COMMENT '审核时间',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `accompany_game` (`accompany_id`,`game_id`),
  KEY `accompany_id` (`accompany_id`),
  KEY `user_id` (`user_id`),
  KEY `game_id` (`game_id`),
  KEY `type_id` (`type_id`),
  KEY `audit_status` (`audit_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='游戏认证表';

-- 游戏名片表(游戏认证后自动生成)
CREATE TABLE IF NOT EXISTS `ba_site_game_card` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `accompany_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '陪玩ID',
  `user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '用户ID',
  `game_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '游戏ID',
  `type_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '陪玩类型ID(关联site_accompany_type)',
  `level_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '陪玩等级ID(关联game_accompany_level)',
  `price` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '接单价格(每小时,元)',
  `rank_tag` varchar(50) NOT NULL DEFAULT '' COMMENT '段位标签',
  `intro` text COMMENT '名片介绍',
  `home_image` varchar(255) NOT NULL DEFAULT '' COMMENT '游戏主页图片(文件URL)',
  `voice_intro` varchar(255) NOT NULL DEFAULT '' COMMENT '语音介绍(文件URL)',
  `voice_intro_duration` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '语音介绍时长(秒)',
  `home_photos` text COMMENT '主页照片(JSON数组,最多三张,文件URL数组)',
  `price_audit_status` varchar(30) NOT NULL DEFAULT 'none' COMMENT '价格审核状态:none=无需审核(价格在区间内),pending=待审核(超过最高价格),pass=审核通过,reject=审核拒绝',
  `price_audit_remark` varchar(255) NOT NULL DEFAULT '' COMMENT '价格审核备注',
  `price_audit_time` bigint(16) unsigned DEFAULT NULL COMMENT '价格审核时间',
  `status` varchar(30) NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `is_complete` tinyint(1) unsigned NOT NULL DEFAULT '0' COMMENT '信息是否完善:0=未完善,1=已完善',
  `is_priority` tinyint(1) unsigned NOT NULL DEFAULT '1' COMMENT '是否优先展示:0=否,1=是',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `accompany_game` (`accompany_id`,`game_id`),
  KEY `accompany_id` (`accompany_id`),
  KEY `user_id` (`user_id`),
  KEY `game_id` (`game_id`),
  KEY `type_id` (`type_id`),
  KEY `level_id` (`level_id`),
  KEY `price_audit_status` (`price_audit_status`),
  KEY `status` (`status`),
  KEY `is_complete` (`is_complete`),
  KEY `is_priority` (`is_priority`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='游戏名片表';
