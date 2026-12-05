-- 平台默认俱乐部抽成比例拆分为：玩法订单、陪玩订单（替代原 platform_club_commission_rate）
INSERT INTO `ba_config` (`name`, `group`, `title`, `tip`, `type`, `value`, `content`, `rule`, `extend`, `weigh`) VALUES
('platform_game_zone_club_commission_rate', 'order', '玩法订单商家抽成默认比例', '俱乐部未单独设置时，玩法专区订单的商家抽成比例，如0.1表示10%', 'number', '0.10', '', '', '', 0),
('platform_accompany_club_commission_rate', 'order', '陪玩订单商家抽成默认比例', '俱乐部未单独设置时，陪玩订单的商家抽成比例，如0.1表示10%', 'number', '0.10', '', '', '', 0)
ON DUPLICATE KEY UPDATE `title`=VALUES(`title`), `tip`=VALUES(`tip`), `value`=VALUES(`value`);

-- 移除旧统一配置项（若存在）
DELETE FROM `ba_config` WHERE `name` = 'platform_club_commission_rate';
