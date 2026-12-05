-- ============================================
-- 用户表新增字段：身份标识和主页背景图
-- ============================================
ALTER TABLE `user` 
ADD COLUMN `is_accompany` tinyint(1) unsigned NOT NULL DEFAULT '0' COMMENT '是否陪玩:0=否,1=是' AFTER `avatar`,
ADD COLUMN `is_merchant` tinyint(1) unsigned NOT NULL DEFAULT '0' COMMENT '是否商家:0=否,1=是' AFTER `is_accompany`,
ADD COLUMN `background_image` varchar(255) NOT NULL DEFAULT '' COMMENT '主页背景图(文件URL)' AFTER `is_merchant`,
ADD INDEX `is_accompany` (`is_accompany`),
ADD INDEX `is_merchant` (`is_merchant`);

-- ============================================
-- 用户资料审核表（头像、背景图上传审核）
-- ============================================
CREATE TABLE IF NOT EXISTS `ba_site_user_profile_audit` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '用户ID',
  `type` varchar(20) NOT NULL DEFAULT '' COMMENT '审核类型:avatar=头像,background=背景图',
  `file_url` varchar(255) NOT NULL DEFAULT '' COMMENT '文件URL',
  `old_file_url` varchar(255) NOT NULL DEFAULT '' COMMENT '原文件URL(审核通过后替换,审核拒绝时保留原文件)',
  `audit_status` varchar(30) NOT NULL DEFAULT 'pending' COMMENT '审核状态:pending=待审核,pass=审核通过,reject=审核拒绝',
  `audit_remark` varchar(255) NOT NULL DEFAULT '' COMMENT '审核备注',
  `audit_time` bigint(16) unsigned DEFAULT NULL COMMENT '审核时间',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `type` (`type`),
  KEY `audit_status` (`audit_status`),
  KEY `user_type_status` (`user_id`, `type`, `audit_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户资料审核表';

-- ============================================
-- 说明：
-- 1. 用户表新增字段：
--    - is_accompany: 是否陪玩（陪玩审核通过时自动更新为1）
--    - is_merchant: 是否商家（商家审核通过时自动更新为1）
--    - background_image: 主页背景图（审核通过后更新）
--
-- 2. 用户资料审核表：
--    - 用户上传头像或背景图时，创建审核记录（audit_status=pending）
--    - 后台审核通过后，更新用户表的对应字段，并更新审核记录状态为pass
--    - 后台审核拒绝后，更新审核记录状态为reject，用户表字段不变
--    - old_file_url: 保存原文件URL，审核拒绝时可以恢复
--
-- 3. 身份标识同步更新：
--    - 陪玩审核通过时（ba_site_accompany.audit_status=pass），自动更新 user.is_accompany=1
--    - 商家审核通过时（如果有商家审核流程），自动更新 user.is_merchant=1
-- ============================================
