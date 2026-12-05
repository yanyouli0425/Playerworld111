-- 收益表/钻石表新增售后关联字段，用于平台二次处理时按俱乐部流水精确回滚
-- after_sale_id: 售后单ID, 0表示非售后流水
-- after_sale_handler_type: 处理方 club=俱乐部处理, platform=平台处理, 空表示非售后流水

ALTER TABLE `ba_site_user_income_log`
ADD COLUMN `after_sale_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '售后单ID(0=非售后流水)',
ADD COLUMN `after_sale_handler_type` varchar(20) NOT NULL DEFAULT '' COMMENT '处理方:club=俱乐部,platform=平台',
ADD KEY `idx_after_sale` (`after_sale_id`, `after_sale_handler_type`);

ALTER TABLE `ba_site_merchant_money_log`
ADD COLUMN `after_sale_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '售后单ID(0=非售后流水)' AFTER `type`,
ADD COLUMN `after_sale_handler_type` varchar(20) NOT NULL DEFAULT '' COMMENT '处理方:club=俱乐部,platform=平台' AFTER `after_sale_id`,
ADD KEY `idx_after_sale` (`after_sale_id`, `after_sale_handler_type`);

ALTER TABLE `ba_site_platform_income_log`
ADD COLUMN `after_sale_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '售后单ID(0=非售后流水)' AFTER `source_no`,
ADD COLUMN `after_sale_handler_type` varchar(20) NOT NULL DEFAULT '' COMMENT '处理方:club=俱乐部,platform=平台' AFTER `after_sale_id`,
ADD KEY `idx_after_sale` (`after_sale_id`, `after_sale_handler_type`);

ALTER TABLE `ba_user_money_log`
ADD COLUMN `after_sale_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '售后单ID(0=非售后流水)' AFTER `memo`,
ADD COLUMN `after_sale_handler_type` varchar(20) NOT NULL DEFAULT '' COMMENT '处理方:club=俱乐部,platform=平台' AFTER `after_sale_id`,
ADD KEY `idx_after_sale` (`after_sale_id`, `after_sale_handler_type`);
