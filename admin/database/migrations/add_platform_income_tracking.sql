-- 1. 在订单表中添加平台抽成和商家收益字段
ALTER TABLE `ba_site_accompany_order`
ADD COLUMN `platform_commission` decimal(10, 2) NOT NULL DEFAULT '0.00' COMMENT '平台抽成金额' AFTER `pay_amount`,
ADD COLUMN `merchant_income` decimal(10, 2) NOT NULL DEFAULT '0.00' COMMENT '商家/陪玩收益金额' AFTER `platform_commission`;

-- 2. 创建平台收益日志表
CREATE TABLE IF NOT EXISTS `ba_site_platform_income_log` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `amount` decimal(10, 2) NOT NULL DEFAULT '0.00' COMMENT '变动金额',
  `before` decimal(10, 2) NOT NULL DEFAULT '0.00' COMMENT '变动前余额',
  `after` decimal(10, 2) NOT NULL DEFAULT '0.00' COMMENT '变动后余额',
  `type` varchar(30) NOT NULL DEFAULT '' COMMENT '变动类型:order_commission=订单抽成,withdraw_fee=提现手续费',
  `source_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '来源ID(订单ID或提现ID)',
  `source_no` varchar(50) NOT NULL DEFAULT '' COMMENT '来源单号',
  `memo` varchar(255) NOT NULL DEFAULT '' COMMENT '备注',
  `createtime` int(10) DEFAULT NULL COMMENT '创建时间',
  `updatetime` int(10) DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `type` (`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='平台收益日志表';
