-- ============================================
-- 预约下单相关数据表修改
-- 创建时间: 2026-01-27
-- ============================================

-- 在陪玩订单表中添加预约时间字段
ALTER TABLE `ba_site_accompany_order` 
ADD COLUMN `appointment_time` bigint(16) unsigned DEFAULT NULL COMMENT '预约时间' AFTER `customer_requirement`;

-- 添加索引，便于查询预约时间
ALTER TABLE `ba_site_accompany_order` 
ADD INDEX `idx_appointment_time` (`appointment_time`);

-- 添加索引，便于查询陪玩和预约时间的组合
ALTER TABLE `ba_site_accompany_order` 
ADD INDEX `idx_accompany_appointment` (`accompany_id`, `appointment_time`);
