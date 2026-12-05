-- ============================================
-- 钻石管理相关数据表
-- 说明：将"余额"改为"钻石"（仅修改显示名称，字段名和表名保持不变）
-- ============================================

-- ============================================
-- 1. 用户表：修改 money 字段注释（余额改为钻石）
-- ============================================
-- 说明：只修改字段注释，字段名 money 保持不变
ALTER TABLE `ba_user` 
  MODIFY COLUMN `money` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '钻石数量';

-- ============================================
-- 2. 钻石充值套餐表
-- ============================================
CREATE TABLE IF NOT EXISTS `ba_site_diamond_package` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT '套餐ID',
  `name` varchar(100) NOT NULL DEFAULT '' COMMENT '套餐名称',
  `pay_amount` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '支付金额(元)',
  `diamond_amount` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '钻石数量',
  `bonus_diamond` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '赠送钻石数量(额外赠送)',
  `total_diamond` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '总钻石数量(钻石数量+赠送钻石)',
  `status` varchar(30) NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `weigh` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '权重(排序)',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `status` (`status`),
  KEY `weigh` (`weigh`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='钻石充值套餐表';

-- ============================================
-- 3. 修改充值订单表：支持钻石充值
-- ============================================
-- 说明：在现有 ba_site_user_recharge_order 表基础上扩展，支持钻石充值
ALTER TABLE `ba_site_user_recharge_order`
  ADD COLUMN `recharge_type` varchar(30) NOT NULL DEFAULT 'diamond' COMMENT '充值类型:diamond=钻石充值' AFTER `id`,
  ADD COLUMN `package_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '充值套餐ID(关联ba_site_diamond_package.id)' AFTER `recharge_type`,
  ADD COLUMN `diamond_amount` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '钻石数量' AFTER `amount`,
  ADD COLUMN `bonus_diamond` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '赠送钻石数量' AFTER `diamond_amount`,
  ADD COLUMN `total_diamond` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '总钻石数量(钻石数量+赠送钻石)' AFTER `bonus_diamond`,
  MODIFY COLUMN `amount` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '支付金额(元)',
  ADD KEY `recharge_type` (`recharge_type`),
  ADD KEY `package_id` (`package_id`);

-- 修改表注释
ALTER TABLE `ba_site_user_recharge_order` COMMENT = '用户钻石充值订单表';

-- ============================================
-- 4. 修改余额变动记录表注释（余额改为钻石）
-- ============================================
-- 说明：只修改表注释和字段注释，字段名和表名保持不变
ALTER TABLE `ba_user_money_log`
  MODIFY COLUMN `money` int(10) NOT NULL DEFAULT '0' COMMENT '变动钻石数量(正数为增加,负数为减少)',
  MODIFY COLUMN `before` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '变动前钻石数量',
  MODIFY COLUMN `after` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '变动后钻石数量';

-- 修改表注释
ALTER TABLE `ba_user_money_log` COMMENT = '用户钻石变动记录表';

-- ============================================
-- 说明：
-- 1. 用户表：只修改 money 字段注释（余额改为钻石），字段名保持不变
-- 2. 钻石充值套餐表：管理充值套餐，支持设置支付金额、钻石数量、赠送钻石
-- 3. 充值订单表：扩展支持钻石充值，添加套餐ID、钻石数量等字段，修改注释为"钻石充值订单表"
-- 4. 余额变动记录表：只修改表注释和字段注释（余额改为钻石），字段名 money 和表名 user_money_log 保持不变
-- 
-- 注意：
-- - 所有字段名和表名保持不变，只修改注释（显示名称）
-- - 底层逻辑继续使用 money 字段和 user_money_log 表进行操作
-- - 前端显示时将"余额"改为"钻石"即可
-- ============================================
