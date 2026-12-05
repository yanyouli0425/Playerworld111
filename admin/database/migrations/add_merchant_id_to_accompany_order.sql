-- ============================================
-- 在陪玩订单表添加商家ID字段
-- 创建时间: 2026-01-27
-- ============================================

-- 添加商家ID字段
ALTER TABLE `ba_site_accompany_order`
  ADD COLUMN `merchant_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '商家ID(俱乐部ID)' AFTER `accompany_user_id`,
  ADD KEY `idx_merchant_id` (`merchant_id`);

-- 更新已有订单的merchant_id（通过陪玩用户ID查找所属俱乐部）
UPDATE `ba_site_accompany_order` ao
INNER JOIN `ba_user` u ON ao.accompany_user_id = u.id
SET ao.merchant_id = u.club_id
WHERE ao.accompany_user_id > 0 AND u.club_id > 0;
