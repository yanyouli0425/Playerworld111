-- ============================================
-- 俱乐部(商家)管理数据表
-- 说明:
-- 1. 现有商家端账号体系使用表:ba_site_merchant(模型表名:site_merchant,表前缀:ba_)
-- 2. 本文件在现有 ba_site_merchant 上扩展“俱乐部入驻信息/审核信息”，并新增“商家标签”相关表
-- ============================================

-- ============================================
-- 1. 扩展商家(俱乐部)表:ba_site_merchant
-- ============================================
-- 关键点:账号密码在审核通过后生成
-- - 为了支持“待审核”阶段无账号名的记录，username 允许为 NULL（唯一索引允许多个 NULL）
ALTER TABLE `ba_site_merchant`
  MODIFY COLUMN `username` varchar(20) NULL DEFAULT NULL COMMENT '用户名',
  ADD COLUMN `account_type` varchar(20) NOT NULL DEFAULT 'main' COMMENT '账号类型:main=主账号,sub=子管理员' AFTER `id`,
  ADD COLUMN `club_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '所属俱乐部ID(子管理员指向主账号ID)' AFTER `account_type`,
  ADD COLUMN `user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '用户ID' AFTER `club_id`,
  ADD COLUMN `club_name` varchar(100) NOT NULL DEFAULT '' COMMENT '俱乐部名称' AFTER `user_id`,
  ADD COLUMN `leader_name` varchar(50) NOT NULL DEFAULT '' COMMENT '负责人' AFTER `club_name`,
  ADD COLUMN `leader_mobile` varchar(20) NOT NULL DEFAULT '' COMMENT '负责人手机号' AFTER `leader_name`,
  ADD COLUMN `leader_email` varchar(100) NOT NULL DEFAULT '' COMMENT '负责人邮箱' AFTER `leader_mobile`,
  ADD COLUMN `business_license` varchar(255) NOT NULL DEFAULT '' COMMENT '营业执照(文件URL)' AFTER `leader_email`,
  ADD COLUMN `logo` varchar(255) NOT NULL DEFAULT '' COMMENT '俱乐部LOGO(文件URL)' AFTER `business_license`,
  ADD COLUMN `intro` varchar(255) NOT NULL DEFAULT '' COMMENT '简介' AFTER `logo`,
  ADD COLUMN `description` text COMMENT '描述' AFTER `intro`,
  ADD COLUMN `audit_status` varchar(30) NOT NULL DEFAULT 'pending' COMMENT '审核状态:pending=待审核,pass=审核通过,reject=审核拒绝' AFTER `description`,
  ADD COLUMN `audit_remark` varchar(255) NOT NULL DEFAULT '' COMMENT '审核备注' AFTER `audit_status`,
  ADD COLUMN `audit_time` bigint(16) unsigned DEFAULT NULL COMMENT '审核时间' AFTER `audit_remark`,
  ADD COLUMN `praise_rate` decimal(5,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '好评率(%)' AFTER `audit_time`,
  ADD COLUMN `experience_count` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '体验人数' AFTER `praise_rate`,
  ADD COLUMN `is_complete` tinyint(1) unsigned NOT NULL DEFAULT '0' COMMENT '信息是否完善:0=否,1=是' AFTER `experience_count`,
  ADD INDEX `account_type` (`account_type`),
  ADD INDEX `club_id` (`club_id`),
  ADD INDEX `user_id` (`user_id`),
  ADD INDEX `is_complete` (`is_complete`),
  ADD INDEX `audit_status` (`audit_status`),
  ADD INDEX `club_name` (`club_name`);

-- ============================================
-- 2. 商家标签表(后台添加)
-- ============================================
CREATE TABLE IF NOT EXISTS `ba_site_merchant_tag` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `name` varchar(50) NOT NULL DEFAULT '' COMMENT '标签名称',
  `status` varchar(30) NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `weigh` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '权重',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`),
  KEY `status` (`status`),
  KEY `weigh` (`weigh`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='商家标签表';

-- ============================================
-- 3. 商家-标签关联表
-- ============================================
CREATE TABLE IF NOT EXISTS `ba_site_merchant_tag_relation` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `merchant_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '商家ID',
  `tag_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '标签ID',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `merchant_tag` (`merchant_id`,`tag_id`),
  KEY `merchant_id` (`merchant_id`),
  KEY `tag_id` (`tag_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='商家-标签关联表';

