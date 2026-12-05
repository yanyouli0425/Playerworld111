-- ============================================
-- 玩法订单(order_type=game_zone)合并到多陪玩 participant 表
-- 创建时间: 2026-05-25
-- ============================================
-- 上线顺序：
--   1) 先执行本 SQL（ALTER accompany_order_participant 加 ratio + from_withhold_response_id；
--      回填 game_zone_order_participant 历史数据；把存量 game_zone 主订单刷成 is_multi_accompany=1）
--   2) 部署本次 PHP 代码改动（GameZoneService::placeOrder 写新表、TeamService/OrderService 放开 game_zone）
--   3) 发布管理后台 / 商家端 Vue（玩法订单 participants 展示）
--   4) 验证线上数据一致后,旧表 ba_game_zone_order_participant 由 DBA 单独安排清理(本次不 drop)
-- ============================================

SET @nowTime = UNIX_TIMESTAMP();

-- ============================================
-- 1. 多陪玩 participant 表新增「分成比例」「来源扣单响应ID」两列
--    ratio: 仅 game_zone 订单使用(累计=100);accompany 多陪玩订单恒 0
--    from_withhold_response_id: 来源扣单响应 ID,便于追溯;非扣单流程恒 0
-- ============================================
ALTER TABLE `ba_accompany_order_participant`
  ADD COLUMN `ratio` decimal(10,4) NOT NULL DEFAULT 0.0000 COMMENT '分成比例(game_zone 用,百分比,总和=100;accompany 多陪玩订单恒 0)' AFTER `refund_amount`,
  ADD COLUMN `from_withhold_response_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '来源扣单响应ID(game_zone 扣单转单回填,0=非扣单或商家手动添加)' AFTER `ratio`,
  ADD INDEX `idx_from_withhold_response_id` (`from_withhold_response_id`);

-- ============================================
-- 2. 历史 game_zone_order_participant 一次性回填到 accompany_order_participant
--    字段语义:
--      - unit_price 取主订单 Order.unit_price(玩法订单各陪玩同价)
--      - duration 取主订单 Order.duration
--      - total_amount = unit_price * duration(单陪玩名下原价)
--      - coupon_share = Order.coupon_amount / participant_count(均摊)
--      - pay_amount = total_amount - coupon_share
--      - status 按主订单状态反推:已完成=finished,已取消=declined,已支付=accepted,其余=pending
--    防重复:UNIQUE KEY uk_order_accompany (order_id, accompany_user_id) + NOT EXISTS 保护
-- ============================================
INSERT INTO `ba_accompany_order_participant`
  (`order_id`,`accompany_id`,`accompany_user_id`,`merchant_id`,`game_card_id`,
   `unit_price`,`duration`,`total_amount`,`coupon_share`,`pay_amount`,
   `platform_commission`,`club_commission`,`accompany_income`,
   `status`,`decline_reason`,`accept_time`,`decline_time`,`finish_time`,`refund_time`,`refund_amount`,
   `ratio`,`from_withhold_response_id`,`create_time`,`update_time`)
SELECT
  gp.order_id,
  0 AS accompany_id,
  gp.accompany_user_id,
  o.merchant_id,
  0 AS game_card_id,
  o.unit_price,
  o.duration,
  ROUND(o.unit_price * o.duration, 2) AS total_amount,
  ROUND(o.coupon_amount / GREATEST((SELECT COUNT(1) FROM `ba_game_zone_order_participant` WHERE `order_id` = gp.order_id),1), 2) AS coupon_share,
  GREATEST(0, ROUND(o.unit_price * o.duration - (o.coupon_amount / GREATEST((SELECT COUNT(1) FROM `ba_game_zone_order_participant` WHERE `order_id` = gp.order_id),1)), 2)) AS pay_amount,
  0 AS platform_commission,
  0 AS club_commission,
  0 AS accompany_income,
  CASE
    WHEN o.order_status = 'completed' THEN 'finished'
    WHEN o.order_status = 'cancelled' THEN 'declined'
    WHEN o.pay_status   = 'paid'      THEN 'accepted'
    ELSE 'pending'
  END AS status,
  '' AS decline_reason,
  IF(o.accept_time > 0, o.accept_time, 0) AS accept_time,
  IF(o.order_status = 'cancelled' AND o.cancel_time > 0, o.cancel_time, 0) AS decline_time,
  IF(o.complete_time > 0, o.complete_time, 0) AS finish_time,
  0 AS refund_time,
  0 AS refund_amount,
  gp.ratio,
  gp.from_withhold_response_id,
  gp.create_time,
  gp.create_time
FROM `ba_game_zone_order_participant` gp
JOIN `ba_site_accompany_order` o ON o.id = gp.order_id
WHERE NOT EXISTS (
  SELECT 1 FROM `ba_accompany_order_participant` ap
  WHERE ap.order_id = gp.order_id AND ap.accompany_user_id = gp.accompany_user_id
);

-- ============================================
-- 3. 把已有 game_zone 主订单一律刷成 is_multi_accompany=1(包含 N=1)
-- ============================================
UPDATE `ba_site_accompany_order`
   SET `is_multi_accompany` = 1
 WHERE `order_type` = 'game_zone'
   AND `is_multi_accompany` = 0;
