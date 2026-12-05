-- 售后表允许一个订单有多条售后记录：去掉 order_id 唯一约束，改为普通索引
ALTER TABLE `ba_site_accompany_order_after_sale`
  DROP INDEX `idx_order_id`,
  ADD INDEX `idx_order_id` (`order_id`);
