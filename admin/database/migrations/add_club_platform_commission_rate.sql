-- 俱乐部表恢复：平台抽成比例（平台为每个俱乐部单独设置，可修改；空则使用统一配置）
ALTER TABLE `ba_site_merchant`
    ADD COLUMN `platform_commission_rate` decimal(5,2) UNSIGNED DEFAULT NULL COMMENT '平台抽成比例(如0.10=10%,空则使用平台统一配置)' AFTER `withdraw_rate`;
