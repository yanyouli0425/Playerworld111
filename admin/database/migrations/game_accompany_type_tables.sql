-- ============================================
-- 游戏陪玩类型与等级配置
-- 说明: 游戏下区分娱乐陪、技术陪,各自有表单配置; 技术陪4等级(一级/二级/三级/明星级), 娱乐陪2等级(普通/明星级), 每等级有接单价格区间
-- ============================================

-- 1. 游戏陪玩类型表(每个游戏2条: 娱乐陪、技术陪)
CREATE TABLE IF NOT EXISTS `ba_site_game_accompany_type` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `game_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '游戏ID',
  `type_kind` varchar(30) NOT NULL DEFAULT '' COMMENT '类型:entertainment=娱乐陪,technical=技术陪',
  `form_config` text COMMENT '申请表单配置(JSON,字段定义、验证规则等)',
  `weigh` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '权重',
  `status` varchar(30) NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `game_type_kind` (`game_id`,`type_kind`),
  KEY `game_id` (`game_id`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='游戏陪玩类型表(娱乐陪/技术陪及各自表单配置)';

-- 2. 游戏陪玩等级表(各类型下的等级及接单价格区间)
CREATE TABLE IF NOT EXISTS `ba_site_game_accompany_level` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `game_accompany_type_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '游戏陪玩类型ID',
  `level_code` varchar(30) NOT NULL DEFAULT '' COMMENT '等级编码:entertainment用normal/star,technical用level1/level2/level3/star',
  `level_name` varchar(50) NOT NULL DEFAULT '' COMMENT '等级名称:普通/明星级/一级/二级/三级/明星级',
  `min_price` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '最低接单价格(元)',
  `max_price` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '最高接单价格(元)',
  `weigh` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '权重(排序)',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `type_level` (`game_accompany_type_id`,`level_code`),
  KEY `game_accompany_type_id` (`game_accompany_type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='游戏陪玩等级及价格区间表';

-- 3. 游戏认证表增加等级ID
ALTER TABLE `ba_site_game_auth`
  ADD COLUMN `level_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '陪玩等级ID(关联game_accompany_level)' AFTER `type_id`,
  ADD KEY `level_id` (`level_id`);
