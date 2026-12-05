-- ============================================
-- 钻石套餐：增加苹果 IAP 商品 ID 映射字段
-- ============================================

ALTER TABLE `ba_site_diamond_package`
  ADD COLUMN `apple_product_id` varchar(128) NOT NULL DEFAULT '' COMMENT '苹果IAP商品ID(App Store Connect Product ID)' AFTER `name`,
  ADD KEY `apple_product_id` (`apple_product_id`);

