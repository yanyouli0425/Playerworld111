-- 订单已计入消费经验的钻石数(实际钻石数,不乘100)
-- 用于订单完成时结算、退款时冲正,避免下单扣钻即累计经验

ALTER TABLE `ba_site_accompany_order`
  ADD COLUMN `consume_exp_recorded` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '已计入消费经验的钻石数' AFTER `refund_total`;
