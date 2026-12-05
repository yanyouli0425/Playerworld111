-- ============================================
-- 用户实名认证（阿里云金融级实名认证）
-- ============================================

-- 1. 用户表新增字段：是否实名认证
ALTER TABLE `ba_user`
ADD COLUMN `is_realname` tinyint(1) unsigned NOT NULL DEFAULT '0' COMMENT '是否实名认证:0=否,1=是' AFTER `is_merchant`,
ADD INDEX `is_realname` (`is_realname`);

-- 2. 用户实名认证记录表（用于追踪 certify_id/状态）
CREATE TABLE IF NOT EXISTS `ba_site_user_realname_log` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '用户ID',
  `verify_type` varchar(30) NOT NULL DEFAULT 'aliyun_face' COMMENT '认证类型:aliyun_face=阿里云刷脸认证',
  `outer_order_no` varchar(64) NOT NULL DEFAULT '' COMMENT '外部订单号',
  `certify_id` varchar(64) NOT NULL DEFAULT '' COMMENT '阿里云CertifyId',
  `scene_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '场景ID',
  `product_code` varchar(50) NOT NULL DEFAULT '' COMMENT '产品码',
  `status` varchar(30) NOT NULL DEFAULT 'pending' COMMENT '状态:pending=处理中,pass=通过,reject=失败',
  `success` varchar(10) NOT NULL DEFAULT '' COMMENT '阿里云Success',
  `passed` varchar(10) NOT NULL DEFAULT '' COMMENT '阿里云Passed',
  `sub_code` varchar(64) NOT NULL DEFAULT '' COMMENT '阿里云SubCode',
  `raw_result` text COMMENT '原始结果(JSON字符串)',
  `verify_time` bigint(16) unsigned DEFAULT NULL COMMENT '认证时间',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `certify_id` (`certify_id`),
  KEY `user_id` (`user_id`),
  KEY `outer_order_no` (`outer_order_no`),
  KEY `status` (`status`),
  KEY `create_time` (`create_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户实名认证记录表';

