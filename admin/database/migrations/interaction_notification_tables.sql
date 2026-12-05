-- ============================================
-- 互动通知表
-- 创建时间: 2026-01-28
-- ============================================

-- 互动通知表
CREATE TABLE IF NOT EXISTS `ba_site_interaction_notification` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `actor_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '操作人ID',
  `notify_user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '被通知人ID',
  `action_type` varchar(30) NOT NULL DEFAULT '' COMMENT '操作类型:like=点赞,collect=收藏,follow=关注',
  `relation_type` varchar(50) NOT NULL DEFAULT 'post' COMMENT '关联类型:post=帖子',
  `relation_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '关联ID(如帖子ID等)',
  `description` varchar(255) NOT NULL DEFAULT '' COMMENT '描述(如:关注了你、赞了你的帖子等)',
  `is_read` tinyint(1) unsigned NOT NULL DEFAULT '0' COMMENT '是否已读:0=未读,1=已读',
  `read_time` bigint(16) unsigned DEFAULT NULL COMMENT '阅读时间',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_notify_user_id` (`notify_user_id`),
  KEY `idx_actor_id` (`actor_id`),
  KEY `idx_action_type` (`action_type`),
  KEY `idx_relation` (`relation_type`,`relation_id`),
  KEY `idx_is_read` (`is_read`),
  KEY `idx_create_time` (`create_time`),
  KEY `idx_notify_read` (`notify_user_id`,`is_read`,`create_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='互动通知表';
