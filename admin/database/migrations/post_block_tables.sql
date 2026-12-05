-- 帖子屏蔽表（用户自行屏蔽帖子，仅对自己不可见）
CREATE TABLE IF NOT EXISTS `ba_site_post_block` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '用户ID(执行屏蔽者)',
  `post_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '帖子ID(被屏蔽帖子)',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user_post` (`user_id`,`post_id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_post_id` (`post_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='帖子屏蔽表';

