-- ============================================
-- 俱乐部聊天 QA 助手（平台 + 商家两级，商家需审核）
-- 物理表前缀以 config/database.php 为准（默认 ba_）
-- ============================================

CREATE TABLE IF NOT EXISTS `ba_site_club_chat_assistant` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `owner_type` enum('platform','merchant') NOT NULL DEFAULT 'platform' COMMENT '所属:platform=平台,merchant=俱乐部(主账号ID)',
  `owner_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '所属ID:平台=0,商家=俱乐部主账号merchant.id',
  `question` varchar(200) NOT NULL DEFAULT '' COMMENT '问题',
  `answer` text NOT NULL COMMENT '答案',
  `weigh` int(11) NOT NULL DEFAULT '0' COMMENT '权重(越大越前)',
  `status` enum('enable','disable') NOT NULL DEFAULT 'disable' COMMENT '启用状态',
  `audit_status` enum('pending','pass','reject') NOT NULL DEFAULT 'pending' COMMENT '审核状态',
  `audit_remark` varchar(255) NOT NULL DEFAULT '' COMMENT '审核备注',
  `audit_time` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '审核时间',
  `create_time` int(10) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` int(10) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_owner` (`owner_type`,`owner_id`),
  KEY `idx_audit` (`audit_status`),
  KEY `idx_status` (`status`),
  KEY `idx_weigh` (`weigh`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='俱乐部聊天QA助手';
