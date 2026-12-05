-- 热门搜索表
CREATE TABLE IF NOT EXISTS `ba_site_hot_search` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `type` varchar(20) NOT NULL DEFAULT '' COMMENT '搜索类型:post=帖子,accompany=陪玩',
  `keyword` varchar(100) NOT NULL DEFAULT '' COMMENT '搜索关键词',
  `search_count` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '搜索次数',
  `last_search_time` bigint(16) unsigned DEFAULT NULL COMMENT '最后搜索时间',
  `audit_status` varchar(20) NOT NULL DEFAULT 'pending' COMMENT '审核状态:pending=待审核,pass=审核通过,reject=审核拒绝',
  `audit_remark` varchar(255) NOT NULL DEFAULT '' COMMENT '审核备注',
  `audit_time` bigint(16) unsigned DEFAULT NULL COMMENT '审核时间',
  `status` varchar(20) NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `weigh` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '权重',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `type_keyword` (`type`,`keyword`),
  KEY `type_audit_status` (`type`,`audit_status`),
  KEY `type_status` (`type`,`status`),
  KEY `search_count` (`search_count`),
  KEY `last_search_time` (`last_search_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='热门搜索表';
