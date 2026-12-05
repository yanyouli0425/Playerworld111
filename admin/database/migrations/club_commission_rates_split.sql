-- 商家抽成比例拆分为：玩法订单抽成、陪玩订单抽成
ALTER TABLE `ba_site_merchant`
    ADD COLUMN `game_zone_commission_rate` decimal(5,2) UNSIGNED DEFAULT NULL COMMENT '玩法订单抽成(如0.10=10%,空则使用平台默认)' AFTER `deposit_status`,
    ADD COLUMN `accompany_commission_rate` decimal(5,2) UNSIGNED DEFAULT NULL COMMENT '陪玩订单抽成(如0.10=10%,空则使用平台默认)' AFTER `game_zone_commission_rate`;
