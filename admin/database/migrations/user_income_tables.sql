-- ============================================
-- 用户收益相关数据表
-- ============================================

-- 用户表新增字段：收益金额
ALTER TABLE `user` 
ADD COLUMN `income_amount` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '收益金额(元)' AFTER `money`,
ADD INDEX `income_amount` (`income_amount`);

-- ============================================
-- 用户收益记录表
-- ============================================
CREATE TABLE IF NOT EXISTS `ba_site_user_income_log` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '用户ID',
  `type` varchar(30) NOT NULL DEFAULT 'income' COMMENT '类型:income=收入,withdraw=提现',
  `amount` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '金额(正数为收入,负数为支出)',
  `before` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '变动前金额',
  `after` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '变动后金额',
  `relation_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '关联ID(订单ID或提现ID)',
  `memo` varchar(255) NOT NULL DEFAULT '' COMMENT '备注',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `type` (`type`),
  KEY `relation_id` (`relation_id`),
  KEY `user_type` (`user_id`, `type`),
  KEY `create_time` (`create_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户收益记录表';

-- ============================================
-- 用户收款账户表
-- ============================================
CREATE TABLE IF NOT EXISTS `ba_site_user_payment_account` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '用户ID',
  `type` varchar(30) NOT NULL DEFAULT 'wechat' COMMENT '类型:wechat=微信,alipay=支付宝',
  `account` varchar(100) NOT NULL DEFAULT '' COMMENT '账号(微信账号或支付宝账号)',
  `real_name` varchar(50) NOT NULL DEFAULT '' COMMENT '真实姓名',
  `bank_name` varchar(100) NOT NULL DEFAULT '' COMMENT '银行名称(仅银行卡)',
  `bank_account` varchar(100) NOT NULL DEFAULT '' COMMENT '银行卡号(仅银行卡)',
  `mobile` varchar(20) NOT NULL DEFAULT '' COMMENT '手机号(仅微信)',
  `qr_code` varchar(255) NOT NULL DEFAULT '' COMMENT '收款码(文件URL)',
  `status` varchar(30) NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `is_default` tinyint(1) unsigned NOT NULL DEFAULT '0' COMMENT '是否默认:0=否,1=是',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `type` (`type`),
  KEY `status` (`status`),
  KEY `user_type` (`user_id`, `type`),
  KEY `user_default` (`user_id`, `is_default`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户收款账户表';

-- ============================================
-- 用户提现表
-- ============================================
CREATE TABLE IF NOT EXISTS `ba_site_user_withdraw` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '用户ID',
  `payment_account_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '收款账户ID',
  `amount` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '提现金额(元)',
  `fee` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '手续费(元)',
  `actual_amount` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '实际到账金额(元)',
  `status` varchar(30) NOT NULL DEFAULT 'pending' COMMENT '状态:pending=待审核,pass=审核通过,reject=审核拒绝,paid=已打款',
  `audit_remark` varchar(255) NOT NULL DEFAULT '' COMMENT '审核备注',
  `audit_time` bigint(16) unsigned DEFAULT NULL COMMENT '审核时间',
  `pay_time` bigint(16) unsigned DEFAULT NULL COMMENT '打款时间',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `payment_account_id` (`payment_account_id`),
  KEY `status` (`status`),
  KEY `user_status` (`user_id`, `status`),
  KEY `create_time` (`create_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户提现表';

-- ============================================
-- 用户交易密码表
-- ============================================
CREATE TABLE IF NOT EXISTS `ba_site_user_trade_password` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '用户ID',
  `password` varchar(255) NOT NULL DEFAULT '' COMMENT '密码(加密存储)',
  `salt` varchar(32) NOT NULL DEFAULT '' COMMENT '密码盐',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户交易密码表';

-- ============================================
-- 用户余额充值订单表
-- ============================================
CREATE TABLE IF NOT EXISTS `ba_site_user_recharge_order` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `order_no` varchar(50) NOT NULL DEFAULT '' COMMENT '订单号',
  `user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '用户ID',
  `amount` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '充值金额(元)',
  `pay_type` varchar(30) NOT NULL DEFAULT '' COMMENT '支付方式:wechat=微信,alipay=支付宝',
  `pay_status` varchar(30) NOT NULL DEFAULT 'unpaid' COMMENT '支付状态:unpaid=未支付,paid=已支付,cancelled=已取消',
  `pay_time` bigint(16) unsigned DEFAULT NULL COMMENT '支付时间',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `order_no` (`order_no`),
  KEY `user_id` (`user_id`),
  KEY `pay_status` (`pay_status`),
  KEY `user_status` (`user_id`, `pay_status`),
  KEY `create_time` (`create_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户余额充值订单表';

-- ============================================
-- 说明：
-- 1. 用户表新增字段 income_amount：存储用户的收益金额
-- 2. 收益记录表：记录所有收益变动（收入和支出），使用正负数区分
-- 3. 收款账户表：支持微信和支付宝两种类型，每个用户可以有多个收款账户
-- 4. 提现表：记录提现申请和审核流程
-- 5. 交易密码表：存储6位数字密码（加密存储）
-- 6. 充值订单表：记录用户余额充值订单
-- 
-- Config表配置项名称（需要在后台配置中添加）：
-- - withdraw_fee_rate: 提现手续费率（百分比，如0.01表示1%）
-- - withdraw_fee_min: 最小手续费（元）
-- - withdraw_fee_max: 最大手续费（元）
-- - withdraw_min_amount: 单次最小提现金额（元）
-- - withdraw_max_amount: 单次最大提现金额（元）
-- - withdraw_daily_limit: 每日提现限额（元）
-- ============================================
