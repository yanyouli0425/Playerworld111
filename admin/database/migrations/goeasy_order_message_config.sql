-- 平台侧 GoEasy(ba_config,group=order):执行后后台「系统配置」可编辑
-- platform_goeasy_platform_team_id:平台客服团队ID,与客户端用户发往平台客服的 team 一致,默认 platform
INSERT INTO `ba_config` (`name`, `group`, `title`, `tip`, `type`, `value`, `content`, `rule`, `extend`, `weigh`) VALUES
('platform_after_sale_apply_notify', 'order', '平台售后-待处理通知管理员模板', '占位符:{order_no},{remark},{scene}。scene=after_sale_new_apply|after_sale_appeal。空则使用系统默认。消息发往平台客服 team', 'textarea', '', '', '', '', 0),
('platform_after_sale_processed_notify_user', 'order', '平台售后-处理完成通知申请人模板', '占位符:{order_no},{pay_amount},{refund_amount},{service_deduct},{remark}。仅处理方为平台时发给售后申请人。空则使用系统默认', 'textarea', '', '', '', '', 0),
('platform_goeasy_platform_team_id', 'order', '平台客服GoEasy团队ID', '与客户端 team 一致,默认填 platform。售后待处理通知发往该团队', 'string', 'platform', '', '', '', 0)
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`), `tip` = VALUES(`tip`), `type` = VALUES(`type`);
