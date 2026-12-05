-- 回滚记录标识：平台二次处理回滚俱乐部流水时写入 is_rollback=1，客户端列表不展示
ALTER TABLE `ba_site_user_income_log`
ADD COLUMN `is_rollback` tinyint(1) unsigned NOT NULL DEFAULT 0 COMMENT '是否回滚记录:0=否,1=是(不展示给客户)' AFTER `after_sale_handler_type`,
ADD KEY `idx_is_rollback` (`is_rollback`);

ALTER TABLE `ba_site_merchant_money_log`
ADD COLUMN `is_rollback` tinyint(1) unsigned NOT NULL DEFAULT 0 COMMENT '是否回滚记录:0=否,1=是(不展示给客户)' AFTER `after_sale_handler_type`,
ADD KEY `idx_is_rollback` (`is_rollback`);

ALTER TABLE `ba_site_platform_income_log`
ADD COLUMN `is_rollback` tinyint(1) unsigned NOT NULL DEFAULT 0 COMMENT '是否回滚记录:0=否,1=是(不展示给客户)' AFTER `after_sale_handler_type`,
ADD KEY `idx_is_rollback` (`is_rollback`);

ALTER TABLE `ba_user_money_log`
ADD COLUMN `is_rollback` tinyint(1) unsigned NOT NULL DEFAULT 0 COMMENT '是否回滚记录:0=否,1=是(不展示给客户)' AFTER `after_sale_handler_type`,
ADD KEY `idx_is_rollback` (`is_rollback`);
