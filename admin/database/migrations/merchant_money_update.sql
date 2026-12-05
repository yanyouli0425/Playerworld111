-- 1. 扩展商户表，增加余额和累计收益字段
ALTER TABLE `ba_site_merchant`
ADD COLUMN `money` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '余额' AFTER `mobile`,
ADD COLUMN `total_money` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '累计收益' AFTER `money`;

-- 2. 新增商户资金变动日志表
CREATE TABLE IF NOT EXISTS `ba_site_merchant_money_log` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `merchant_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '商家ID',
  `money` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '变动金额',
  `before` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '变动前余额',
  `after` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '变动后余额',
  `memo` varchar(255) NOT NULL DEFAULT '' COMMENT '备注',
  `type` varchar(30) NOT NULL DEFAULT '' COMMENT '变动类型:order_commission=订单分润,withdraw=提现,system_adjust=系统调整',
  `createtime` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  PRIMARY KEY (`id`),
  KEY `merchant_id` (`merchant_id`),
  KEY `type` (`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='商家资金变动日志表';
