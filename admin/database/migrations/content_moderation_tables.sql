-- 阿里云机审异步任务表(视频/语音)
CREATE TABLE IF NOT EXISTS `ba_site_content_moderation_task` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `biz_type` varchar(32) NOT NULL DEFAULT '' COMMENT '业务类型:post=帖子,accompany=陪玩入驻,game_card=游戏名片',
  `biz_id` int unsigned NOT NULL DEFAULT 0 COMMENT '业务记录ID',
  `media_type` varchar(16) NOT NULL DEFAULT '' COMMENT '媒体类型:video=视频,voice=语音',
  `media_url` varchar(500) NOT NULL DEFAULT '' COMMENT '媒体URL',
  `task_id` varchar(64) NOT NULL DEFAULT '' COMMENT '阿里云任务ID',
  `service` varchar(64) NOT NULL DEFAULT '' COMMENT '机审service标识',
  `base_status` varchar(16) NOT NULL DEFAULT 'pass' COMMENT '同步审核基线:pass=可通过,pending=需人工',
  `status` varchar(16) NOT NULL DEFAULT 'pending' COMMENT '任务状态:pending=待出结果,pass=合规,reject=违规,review=疑似,error=异常',
  `risk_level` varchar(16) NOT NULL DEFAULT '' COMMENT '风险等级:none,low,medium,high',
  `result_labels` varchar(500) NOT NULL DEFAULT '' COMMENT '命中标签',
  `retry_count` int unsigned NOT NULL DEFAULT 0 COMMENT '查询重试次数',
  `create_time` int unsigned NULL DEFAULT NULL COMMENT '创建时间',
  `update_time` int unsigned NULL DEFAULT NULL COMMENT '更新时间',
  `finish_time` int unsigned NULL DEFAULT NULL COMMENT '完成时间',
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`),
  KEY `idx_biz` (`biz_type`,`biz_id`),
  KEY `idx_task_id` (`task_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='内容机审异步任务表';

-- 游戏名片增加内容机审状态字段(原仅有价格审核)
ALTER TABLE `ba_site_game_card`
  ADD COLUMN `content_audit_status` varchar(16) NOT NULL DEFAULT 'pass' COMMENT '内容审核状态:pass=通过,pending=待审核,reject=拒绝' AFTER `price_audit_time`;
