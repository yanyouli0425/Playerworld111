-- =====================================================
-- 收款账户表添加银行卡类型支持
-- 创建时间: 2026-01-27
-- =====================================================

-- 修改商家端收款账户表，添加银行卡类型和相关字段
ALTER TABLE `ba_site_merchant_payment_account` 
MODIFY COLUMN `type` varchar(30) NOT NULL DEFAULT 'wechat' COMMENT '类型:wechat=微信,alipay=支付宝,bank=银行卡',
ADD COLUMN `bank_name` varchar(100) NOT NULL DEFAULT '' COMMENT '银行名称(仅银行卡)' AFTER `mobile`,
ADD COLUMN `bank_account` varchar(100) NOT NULL DEFAULT '' COMMENT '银行卡号(仅银行卡)' AFTER `bank_name`;
