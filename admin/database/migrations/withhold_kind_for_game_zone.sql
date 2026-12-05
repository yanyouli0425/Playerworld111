-- ============================================
-- 玩法订单快速扣单（多陪玩，固定 N 名）相关数据表变更
-- 创建时间: 2026-05-20
-- ============================================
-- 上线顺序：
--   1) 先执行本 SQL（含 5 块 ALTER：game_zone、withhold_order、withhold_response、withhold_qualified_accompany、game_zone_order_participant）
--   2) 部署本次 PHP 代码改动（含 GameZoneService::placeOrder() 直下守卫与 WithholdService 玩法扣单分支）
--   3) 发布管理后台 / 商家端 Vue + i18n（玩法发布表单可录入 accompany_count，分账弹窗一键均分）
--   4) uniapp 端按新协议强制更新：玩法订单页改走「扣单两段式」流程；旧版本调用 GameZone.placeOrder 会被后端拒绝
-- ============================================

SET @nowTime = UNIX_TIMESTAMP();

-- ============================================
-- 1. 玩法专区表：新增「所需陪玩数量(N)」字段
-- ============================================
-- 说明：N=1 等价单陪玩玩法；N>=2 则下单时必须勾选恰好 N 名陪玩才能生成正式订单
ALTER TABLE `ba_site_game_zone`
  ADD COLUMN `accompany_count` int(10) unsigned NOT NULL DEFAULT 1 COMMENT '所需陪玩数量(N)=下单时必须勾选的人数, 1=单陪玩玩法' AFTER `price`;

-- ============================================
-- 2. 扣单表：新增「订单类型/玩法快照/俱乐部范围/所需陪玩数量」
-- ============================================
ALTER TABLE `ba_site_withhold_order`
  ADD COLUMN `kind` varchar(20) NOT NULL DEFAULT 'accompany' COMMENT '扣单类型:accompany=陪玩扣单,game_zone=玩法扣单' AFTER `user_id`,
  ADD COLUMN `zone_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '玩法专区ID(kind=game_zone 必填)' AFTER `kind`,
  ADD COLUMN `merchant_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '商家(俱乐部)ID(kind=game_zone 必填,快照自玩法 merchant_id)' AFTER `zone_id`,
  ADD COLUMN `accompany_club_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '扇出俱乐部ID(kind=game_zone 必填,通常与 merchant_id 一致)' AFTER `merchant_id`,
  ADD COLUMN `accompany_count_required` smallint(5) unsigned NOT NULL DEFAULT 1 COMMENT '需选择陪玩数量(下扣单时从 game_zone 快照,创建订单时必须 count(response_ids)=该值)' AFTER `accompany_club_id`,
  ADD INDEX `idx_kind_status_create` (`kind`, `status`, `create_time`),
  ADD INDEX `idx_zone_id` (`zone_id`),
  ADD INDEX `idx_merchant_id` (`merchant_id`);

-- ============================================
-- 3. 扣单响应表：新增「订单类型/是否被选中/选中时间」
-- ============================================
-- 说明：
--   - 玩法扣单生单时(用户从响应里勾选 N 名)将选中的响应记录置 is_selected=1
--   - finish/售后分账弹窗按 is_selected=1 + status='selected' 回填候选陪玩
ALTER TABLE `ba_site_withhold_response`
  ADD COLUMN `kind` varchar(20) NOT NULL DEFAULT 'accompany' COMMENT '扣单类型:accompany=陪玩扣单,game_zone=玩法扣单(与扣单 kind 同步)' AFTER `withhold_id`,
  ADD COLUMN `is_selected` tinyint(1) NOT NULL DEFAULT 0 COMMENT '是否被买家选中:0=否,1=是' AFTER `status`,
  ADD COLUMN `selected_at` bigint(16) unsigned NOT NULL DEFAULT 0 COMMENT '被选中时间(0=未选中)' AFTER `is_selected`,
  ADD INDEX `idx_kind` (`kind`),
  ADD INDEX `idx_is_selected` (`is_selected`);

-- ============================================
-- 4. 扣单合格陪玩关联表：新增「订单类型」
-- ============================================
-- 说明：玩法扣单的合格集合来自「俱乐部 active+pass 成员」，与陪玩扣单(按游戏/类型/价格匹配)逻辑不同
ALTER TABLE `ba_site_withhold_qualified_accompany`
  ADD COLUMN `kind` varchar(20) NOT NULL DEFAULT 'accompany' COMMENT '扣单类型:accompany=陪玩扣单,game_zone=玩法扣单' AFTER `withhold_id`,
  ADD INDEX `idx_kind` (`kind`);

-- ============================================
-- 5. 玩法专区订单参与陪玩分成表：新增「来源响应ID」
-- ============================================
-- 说明：来自扣单的 participant 记录响应 ID,便于追溯;商家在 finish 弹窗手动加的陪玩=0
ALTER TABLE `ba_game_zone_order_participant`
  ADD COLUMN `from_withhold_response_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '来自哪条扣单响应=0 表示商家手动加' AFTER `ratio`;

-- ============================================
-- 业务逻辑说明
-- ============================================
-- 1. 玩法订单全量切换为「扣单两段式」入口：
--    a) 用户进入玩法详情 → 读取 accompany_count=N → 前端提示「需选 N 名陪玩」
--    b) 用户发起扣单(kind=game_zone, zone_id=X) → 服务端快照写入 accompany_count_required
--    c) 扇出范围：ba_accompany_club WHERE merchant_id=玩法.merchant_id AND member_status='active' AND apply_status='pass'
--    d) 陪玩响应(status='responded') → 用户从响应里勾选恰好 N 名 → 调 WithholdOrder.createGameZoneOrder
--    e) 服务端校验 count(response_ids)==accompany_count_required → 落 accompany_order(order_type=game_zone) + N 行 game_zone_order_participant(ratio=0)
--    f) 选中的响应置 is_selected=1, status='selected'; 扣单 status='ordered' + order_id 回写
--
-- 2. 分账(俱乐部手动分成):
--    a) 商家 finishZoneWithParticipants 弹窗预填扣单选中的 N 名陪玩(可改/可加/可删)
--    b) 前端「一键均分」按钮:N=2→50/50, N=3→33.33/33.33/33.34, N=4→25 等分(最后 1 个吃 0.01%)
--    c) 后端 settleGameZoneOrderWithParticipants 改为「俱乐部抽佣吸收尾差」:
--       - 陪玩各自按 ratio 算金额(向下取整 2 位)
--       - 俱乐部抽佣 = pay_amount - 平台抽佣 - sum(陪玩金额),自动吸收 bcmul 取整差
--    d) 售后单弹窗复用同一份候选陪玩,settleGameZoneAfterSaleFirstTime 共用同一套尾差兜底
