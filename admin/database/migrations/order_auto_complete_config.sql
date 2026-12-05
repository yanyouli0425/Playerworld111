INSERT INTO `ba_config` (`name`, `group`, `title`, `tip`, `type`, `value`, `content`, `rule`, `extend`, `weigh`) VALUES
('order_auto_complete_minutes', 'order', '订单自动完成超时时间（分钟）', '陪玩/玩法专区订单在服务结束后多少分钟未确认则自动完成', 'number', '30', '', '', '', 0)
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`), `tip` = VALUES(`tip`), `type` = VALUES(`type`), `value` = VALUES(`value`);

