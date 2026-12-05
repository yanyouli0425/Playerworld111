-- 店铺端 GoEasy 文案模板：存 ba_site_merchant，商家在俱乐部资料中维护；空则代码内默认文案
-- 与平台侧区分：平台客服 team 待处理、平台处理完成通知申请人等见 goeasy_order_message_config.sql（ba_config）
ALTER TABLE `ba_site_merchant`
ADD COLUMN `goeasy_tpl_order_pay_merchant` TEXT NULL COMMENT '玩法订单支付成功通知俱乐部主账号(GoEasy私聊),占位符{order_no}{pay_amount}' AFTER `description`,
ADD COLUMN `goeasy_tpl_order_accepted_user` TEXT NULL COMMENT '玩法订单商家接单后通知下单用户,占位符{order_no}' AFTER `goeasy_tpl_order_pay_merchant`,
ADD COLUMN `goeasy_tpl_order_confirmed_user` TEXT NULL COMMENT '订单确认完成通知用户(含陪玩/玩法),占位符{order_no}' AFTER `goeasy_tpl_order_accepted_user`,
ADD COLUMN `goeasy_tpl_after_sale` TEXT NULL COMMENT '售后处理完成通知申请人及俱乐部主账号(GoEasy私聊),占位符{order_no}{pay_amount}{refund_amount}{service_deduct}{remark}' AFTER `goeasy_tpl_order_confirmed_user`;
