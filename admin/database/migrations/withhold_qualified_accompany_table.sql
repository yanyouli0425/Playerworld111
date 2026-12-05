-- ============================================
-- 扣单符合条件的陪玩关联表
-- 创建时间: 2026-01-29
-- ============================================

-- 扣单符合条件的陪玩关联表
CREATE TABLE IF NOT EXISTS `ba_site_withhold_qualified_accompany` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `withhold_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '扣单ID',
  `accompany_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '陪玩ID',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_withhold_accompany` (`withhold_id`,`accompany_id`),
  KEY `idx_withhold_id` (`withhold_id`),
  KEY `idx_accompany_id` (`accompany_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='扣单符合条件的陪玩关联表';
