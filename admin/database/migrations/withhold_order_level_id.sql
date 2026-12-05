-- ============================================
-- 扣单表新增「陪玩等级ID」字段
-- 创建时间: 2026-05-25
-- 说明: 为陪玩扣单(kind=accompany)新增等级筛选；玩法扣单(kind=game_zone)不使用该字段
-- 上线顺序：
--   1) 执行本 SQL
--   2) 部署本次 PHP 代码改动（含 WithholdOrder.create 新增 level_id 参数与 getQualifiedAccompanyList 等级筛选）
--   3) 发布 uniapp 端：扣单创建表单可选「陪玩等级」级联选择，调用 /api/withholdOrder/getLevelList
-- ============================================

ALTER TABLE `ba_site_withhold_order`
  ADD COLUMN `level_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '陪玩等级ID(关联site_game_accompany_level,0=不限,可选,kind=accompany 有效)' AFTER `type_id`,
  ADD INDEX `idx_level_id` (`level_id`);
