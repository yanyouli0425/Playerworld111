-- 用户标签系统数据表
-- 表前缀：ba_site_
-- 根据最终版方案设计，遵循项目规范

-- 1. 标签定义表
CREATE TABLE IF NOT EXISTS `ba_site_user_tag` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `name` varchar(50) NOT NULL DEFAULT '' COMMENT '标签名称',
  `weight_base` int(10) unsigned NOT NULL DEFAULT '10' COMMENT '标签基础权重(1-20,统一计算用)',
  `status` varchar(30) NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `weigh` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '权重',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`),
  KEY `idx_weigh` (`weigh`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户隐藏标签定义表(全程对前端不可见)';

-- 2. 行为类型定义表（固化10大核心行为）
CREATE TABLE IF NOT EXISTS `ba_site_user_behavior_type` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `name` varchar(50) NOT NULL DEFAULT '' COMMENT '行为名称(固化10大核心)',
  `module` varchar(30) NOT NULL DEFAULT '' COMMENT '所属模块:forum=论坛,play=陪玩,game_zone=玩法专区,common=通用',
  `is_core` tinyint(1) unsigned NOT NULL DEFAULT '0' COMMENT '是否核心行为:1=是(×2倍数),0=否',
  `status` varchar(30) NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_status_module` (`status`,`module`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='固化10大核心行为类型表(无code码)';

-- 3. 行为-标签映射配置表（核心配置表）
CREATE TABLE IF NOT EXISTS `ba_site_user_behavior_tag_mapping` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `behavior_type_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '关联行为ID',
  `tag_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '关联标签ID',
  `condition_type` tinyint(1) unsigned NOT NULL DEFAULT '0' COMMENT '条件类型:0=无,1=游戏类型,2=关键词',
  `condition_config` json DEFAULT NULL COMMENT '条件配置(仅对应条件类型,后台自动转换)',
  `base_count` tinyint(2) unsigned NOT NULL DEFAULT '1' COMMENT '单次触发基础次数',
  `base_weight` int(10) unsigned NOT NULL DEFAULT '5' COMMENT '单次触发基础权重',
  `max_count` int(10) unsigned NOT NULL DEFAULT '50' COMMENT '该规则累计次数上限(0=无上限)',
  `status` varchar(30) NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_behavior_tag` (`behavior_type_id`,`tag_id`),
  KEY `idx_tag_id` (`tag_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='行为-标签核心映射配置表(无code码)';

-- 4. 用户标签权重表（数量+权重双维度核心存储）
CREATE TABLE IF NOT EXISTS `ba_site_user_tag_weight` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '关联用户ID',
  `tag_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '关联标签ID',
  `trigger_count` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '标签累计触发次数(数量维度)',
  `total_weight` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '标签累计权重值(权重维度)',
  `last_trigger_time` bigint(16) unsigned DEFAULT NULL COMMENT '最后触发时间',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user_tag` (`user_id`,`tag_id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_tag_id` (`tag_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户标签数量+权重核心存储表';

-- 5. 全局权重规则表（单条记录极简配置）
CREATE TABLE IF NOT EXISTS `ba_site_user_tag_weight_rule` (
  `id` int(10) unsigned NOT NULL DEFAULT '1' COMMENT '固定ID=1(单条全局规则,无需新增)',
  `time_decay_rate` float NOT NULL DEFAULT '0.95' COMMENT '日衰减率(0.9-1,越小衰减越快)',
  `max_total_weight` int(10) unsigned NOT NULL DEFAULT '200' COMMENT '单标签权重上限',
  `min_effect_count` tinyint(2) unsigned NOT NULL DEFAULT '2' COMMENT '标签有效最小次数(低于不参与匹配)',
  `min_effect_weight` int(10) unsigned NOT NULL DEFAULT '10' COMMENT '标签有效最小权重(低于不参与匹配)',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '最后更新时间',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户标签全局权重规则表(单条记录)';

-- 6. 内容分类-标签关联表（支持默认配置）
CREATE TABLE IF NOT EXISTS `ba_site_content_cate_tag` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `content_type` tinyint(1) unsigned NOT NULL DEFAULT '0' COMMENT '内容类型:1=帖子,2=陪玩,3=玩法专区',
  `content_cate_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '内容分类ID:0=默认配置(该类型全局生效),非0=具体分类ID',
  `tag_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '关联标签ID',
  `match_weight` tinyint(2) unsigned NOT NULL DEFAULT '1' COMMENT '匹配权重(1-5,提升优先级)',
  `status` varchar(30) NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_cate_tag` (`content_type`,`content_cate_id`,`tag_id`) COMMENT '0=默认配置,保证同类型+默认/分类+标签唯一',
  KEY `idx_tag_id` (`tag_id`,`content_type`,`status`),
  KEY `idx_cate` (`content_type`,`content_cate_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='内容分类-标签统一配置表(0=默认配置,所有内容自动继承)';

-- 7. 用户行为日志表（仅后台追溯，无冗余）
CREATE TABLE IF NOT EXISTS `ba_site_user_behavior_log` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '用户ID',
  `behavior_type_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '行为ID',
  `content_type` tinyint(1) unsigned NOT NULL DEFAULT '0' COMMENT '关联内容类型:1=帖子,2=陪玩,3=玩法专区',
  `content_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '关联内容ID',
  `tag_ids` json DEFAULT NULL COMMENT '触发标签ID列表',
  `add_counts` json DEFAULT NULL COMMENT '本次新增次数({tag_id:count})',
  `add_weights` json DEFAULT NULL COMMENT '本次新增权重({tag_id:weight})',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '触发时间',
  PRIMARY KEY (`id`),
  KEY `idx_user_behavior` (`user_id`,`behavior_type_id`,`create_time`),
  KEY `idx_create_time` (`create_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户行为打标日志表(仅后台可见,无code码)';

-- ============================================
-- 10大核心行为初始化数据
-- ============================================
SET @nowTime = UNIX_TIMESTAMP();

INSERT INTO `ba_site_user_behavior_type` (`id`, `name`, `module`, `is_core`, `status`, `create_time`, `update_time`) VALUES
(1, '查看帖子', 'forum', 0, 'enable', @nowTime, @nowTime),
(2, '发布帖子', 'forum', 1, 'enable', @nowTime, @nowTime),
(3, '帖子点赞', 'forum', 0, 'enable', @nowTime, @nowTime),
(4, '帖子收藏', 'forum', 0, 'enable', @nowTime, @nowTime),
(5, '关注用户', 'common', 0, 'enable', @nowTime, @nowTime),
(6, '查看陪玩', 'play', 0, 'enable', @nowTime, @nowTime),
(7, '陪玩下单', 'play', 1, 'enable', @nowTime, @nowTime),
(8, '搜索内容', 'common', 0, 'enable', @nowTime, @nowTime),
(9, '查看玩法专区', 'game_zone', 0, 'enable', @nowTime, @nowTime),
(10, '下单玩法专区', 'game_zone', 1, 'enable', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- ============================================
-- 全局权重规则初始化数据（固定ID=1）
-- ============================================
INSERT INTO `ba_site_user_tag_weight_rule` (`id`, `time_decay_rate`, `max_total_weight`, `min_effect_count`, `min_effect_weight`, `update_time`) VALUES
(1, 0.95, 200, 2, 10, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;
