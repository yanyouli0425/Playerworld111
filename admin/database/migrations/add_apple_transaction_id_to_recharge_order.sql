-- ============================================
-- 充值订单：增加苹果 IAP 交易幂等字段
-- ============================================

ALTER TABLE `ba_site_user_recharge_order`
  ADD COLUMN `apple_transaction_id` varchar(64) NULL DEFAULT NULL COMMENT '苹果IAP交易ID(transactionId)，用于幂等' AFTER `pay_time`,
  ADD UNIQUE KEY `uniq_apple_transaction_id` (`apple_transaction_id`);

