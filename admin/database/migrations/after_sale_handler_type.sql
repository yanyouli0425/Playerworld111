-- 售后表增加处理方字段：有俱乐部时优先俱乐部处理，双方可上诉转平台处理
ALTER TABLE `ba_site_accompany_order_after_sale`
  ADD COLUMN `handler_type` varchar(30) NOT NULL DEFAULT 'platform' COMMENT '处理方:club=俱乐部处理,platform=平台处理' AFTER `status`;
