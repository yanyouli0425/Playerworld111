-- =====================================================
-- 一级分销系统 数据表设计
-- 创建时间: 2026-01-27
-- =====================================================

-- -----------------------------------------------------
-- 1. 用户表扩展：添加邀请码和上级ID字段
-- -----------------------------------------------------
-- 注意：执行前请先备份数据！
-- 如果字段已存在且有唯一索引，需要先删除索引，修改字段，再重新添加索引

-- 步骤1：删除已存在的唯一索引（如果存在，执行前请确认）
-- ALTER TABLE `ba_user` DROP INDEX `uk_invite_code`;

-- 步骤2：添加 invite_code 字段（如果不存在）
-- 如果字段已存在，请先执行：ALTER TABLE `ba_user` MODIFY COLUMN `invite_code` varchar(20) DEFAULT NULL COMMENT '邀请码(唯一)';
ALTER TABLE `ba_user` 
ADD COLUMN `invite_code` varchar(20) DEFAULT NULL COMMENT '邀请码(唯一)' AFTER `club_id`;

-- 步骤3：将现有空字符串更新为NULL（避免唯一索引冲突）
UPDATE `ba_user` SET `invite_code` = NULL WHERE `invite_code` = '';

-- 步骤4：添加 parent_id 字段（如果不存在）
ALTER TABLE `ba_user` 
ADD COLUMN `parent_id` int(11) UNSIGNED NOT NULL DEFAULT 0 COMMENT '上级用户ID(一级分销)' AFTER `invite_code`;

-- 步骤5：添加唯一索引（NULL值不参与唯一性检查，所以多个NULL不会冲突）
ALTER TABLE `ba_user` ADD UNIQUE KEY `uk_invite_code` (`invite_code`);

-- 步骤6：添加parent_id索引
ALTER TABLE `ba_user` ADD KEY `idx_parent_id` (`parent_id`);

-- -----------------------------------------------------
-- 2. 邀请码表（用于快速查询和统计）
-- -----------------------------------------------------
DROP TABLE IF EXISTS `ba_site_user_invite`;
CREATE TABLE `ba_site_user_invite` (
    `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
    `user_id` int(11) UNSIGNED NOT NULL DEFAULT 0 COMMENT '用户ID',
    `invite_code` varchar(20) NOT NULL DEFAULT '' COMMENT '邀请码(唯一)',
    `invite_count` int(11) UNSIGNED NOT NULL DEFAULT 0 COMMENT '邀请人数',
    `total_commission` decimal(10,2) UNSIGNED NOT NULL DEFAULT '0.00' COMMENT '累计佣金(元)',
    `create_time` bigint(16) UNSIGNED DEFAULT NULL COMMENT '创建时间',
    `update_time` bigint(16) UNSIGNED DEFAULT NULL COMMENT '更新时间',
    
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_user_id` (`user_id`),
    UNIQUE KEY `uk_invite_code` (`invite_code`),
    KEY `idx_invite_count` (`invite_count`),
    KEY `idx_total_commission` (`total_commission`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户邀请码表';

-- -----------------------------------------------------
-- 3. 扩展收益记录表：添加分销相关字段
-- -----------------------------------------------------
ALTER TABLE `ba_site_user_income_log`
ADD COLUMN `source_type` varchar(30) NOT NULL DEFAULT 'order' COMMENT '来源类型:order=订单收益,distribution=分销佣金,club=俱乐部抽成' AFTER `type`,
ADD COLUMN `order_id` int(10) UNSIGNED NOT NULL DEFAULT 0 COMMENT '关联订单ID(source_type=order或distribution时有效)' AFTER `source_type`,
ADD COLUMN `order_type` varchar(30) NOT NULL DEFAULT '' COMMENT '订单类型:accompany=陪玩订单,game_zone=玩法专区订单' AFTER `order_id`,
ADD COLUMN `distribution_user_id` int(10) UNSIGNED NOT NULL DEFAULT 0 COMMENT '分销用户ID(上级用户ID,source_type=distribution时有效)' AFTER `order_type`,
ADD COLUMN `club_id` int(10) UNSIGNED NOT NULL DEFAULT 0 COMMENT '俱乐部ID(source_type=club时有效)' AFTER `distribution_user_id`,
ADD COLUMN `commission_rate` decimal(5,2) UNSIGNED NOT NULL DEFAULT '0.00' COMMENT '佣金比例(百分比,如0.10表示10%)' AFTER `club_id`,
ADD KEY `idx_source_type` (`source_type`),
ADD KEY `idx_order_id` (`order_id`),
ADD KEY `idx_distribution_user_id` (`distribution_user_id`),
ADD KEY `idx_club_id` (`club_id`),
ADD KEY `idx_order_type` (`order_type`);

-- -----------------------------------------------------
-- 4. 俱乐部表扩展：添加抽成比例字段
-- -----------------------------------------------------
ALTER TABLE `ba_site_merchant`
ADD COLUMN `commission_rate` decimal(5,2) UNSIGNED DEFAULT NULL COMMENT '俱乐部订单抽成比例(百分比,如0.10表示10%,NULL表示使用平台默认比例,用于订单分佣,俱乐部可修改)' AFTER `deposit_status`,
ADD COLUMN `withdraw_rate` decimal(5,2) UNSIGNED DEFAULT NULL COMMENT '俱乐部提现抽成比例(百分比,如0.05表示5%,NULL表示使用平台默认比例,用于机构提现,仅平台可修改)' AFTER `commission_rate`;

-- -----------------------------------------------------
-- 5. 陪玩表扩展：添加提现抽成比例字段
-- -----------------------------------------------------
ALTER TABLE `ba_site_accompany`
ADD COLUMN `withdraw_rate` decimal(5,2) UNSIGNED DEFAULT NULL COMMENT '陪玩提现抽成比例(百分比,如0.05表示5%,NULL表示使用平台默认比例,仅平台可修改)' AFTER `status`;

-- -----------------------------------------------------
-- 6. 商家端收款账户表
-- -----------------------------------------------------
DROP TABLE IF EXISTS `ba_site_merchant_payment_account`;
CREATE TABLE `ba_site_merchant_payment_account` (
    `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
    `merchant_id` int(11) UNSIGNED NOT NULL DEFAULT 0 COMMENT '商家ID(俱乐部ID)',
    `type` varchar(30) NOT NULL DEFAULT 'wechat' COMMENT '类型:wechat=微信,alipay=支付宝',
    `account` varchar(100) NOT NULL DEFAULT '' COMMENT '账号(微信账号或支付宝账号)',
    `real_name` varchar(50) NOT NULL DEFAULT '' COMMENT '真实姓名',
    `mobile` varchar(20) NOT NULL DEFAULT '' COMMENT '手机号(仅微信)',
    `qr_code` varchar(255) NOT NULL DEFAULT '' COMMENT '收款码(文件URL)',
    `status` varchar(30) NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
    `is_default` tinyint(1) UNSIGNED NOT NULL DEFAULT '0' COMMENT '是否默认:0=否,1=是',
    `create_time` bigint(16) UNSIGNED DEFAULT NULL COMMENT '创建时间',
    `update_time` bigint(16) UNSIGNED DEFAULT NULL COMMENT '更新时间',
    
    PRIMARY KEY (`id`),
    KEY `idx_merchant_id` (`merchant_id`),
    KEY `idx_type` (`type`),
    KEY `idx_status` (`status`),
    KEY `idx_merchant_type` (`merchant_id`, `type`),
    KEY `idx_merchant_default` (`merchant_id`, `is_default`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='商家端收款账户表';

-- -----------------------------------------------------
-- 7. 商家端提现表（复用现有提现表结构，通过target_type='club'区分）
-- -----------------------------------------------------
-- 说明：商家端提现使用现有的 ba_site_user_withdraw 表
-- 通过 target_type='club' 和 target_id=俱乐部ID 来标识商家端提现
-- 商家端提现时，user_id 为俱乐部关联的用户ID（ba_site_merchant.user_id）

-- =====================================================
-- 字段说明与业务逻辑
-- =====================================================
-- 
-- 【邀请码生成规则】
-- 
-- 1. 注册时生成：
--    - 用户注册成功后，自动生成唯一邀请码
--    - 邀请码格式：8位随机字符串（字母+数字）
--    - 同时创建 ba_site_user_invite 记录
-- 
-- 2. 手机号+验证码登录未注册时生成：
--    - 用户通过手机号+验证码登录，如果用户不存在，自动注册
--    - 注册时生成邀请码
-- 
-- 3. 注册时可输入推荐码：
--    - 用户注册时，可以输入推荐人的邀请码
--    - 系统根据邀请码查找推荐人，设置 parent_id
--    - 如果邀请码不存在或无效，parent_id 为 0
-- 
-- 【分销逻辑】
-- 
-- 1. 用户下单陪玩或玩法专区后：
--    - 如果下单用户有上级(parent_id > 0)：
--      a. 计算上级分销佣金 = 实付金额 * 一级分销比例（比例使用小数，如0.10表示10%）
--      b. 记录分销收益到 ba_site_user_income_log (source_type='distribution')
--      c. 更新上级用户的 income_amount
--      d. 更新 ba_site_user_invite 的 total_commission 和 invite_count
-- 
-- 2. 陪玩收益计算：
--    - 如果陪玩有俱乐部(club_id > 0)：
--      a. 计算俱乐部抽成 = 实付金额 * 俱乐部抽成比例（比例使用小数，如0.10表示10%）
--      b. 记录俱乐部收益到 ba_site_user_income_log (source_type='club')
--      c. 陪玩收益 = 实付金额 - 上级分销佣金 - 俱乐部抽成
--    - 如果陪玩没有俱乐部：
--      a. 陪玩收益 = 实付金额 - 上级分销佣金
-- 
-- 3. 俱乐部订单抽成比例优先级：
--    - 优先使用 ba_site_merchant.commission_rate
--    - 如果俱乐部抽成比例为 NULL，使用平台默认抽成比例(Config配置:platform_club_commission_rate)
--    - 权限说明：俱乐部可以修改自己的 commission_rate，平台也可以修改
-- 
-- 【提现抽成逻辑】
-- 
-- 1. 机构提现（俱乐部提现）：
--    - 平台抽成比例：Config配置(platform_withdraw_rate)
--    - 俱乐部抽成比例：ba_site_merchant.withdraw_rate
--    - 优先级：俱乐部配置 > 平台配置
--    - 如果俱乐部 withdraw_rate 为 NULL，使用平台配置
--    - 权限说明：ba_site_merchant.withdraw_rate 仅平台可修改，俱乐部不可修改
-- 
-- 2. 陪玩提现：
--    - 平台抽成比例：Config配置(platform_withdraw_rate)
--    - 个人抽成比例：ba_site_accompany.withdraw_rate（陪玩个人配置）
--    - 优先级：个人配置 > 平台配置
--    - 如果个人配置为 NULL，使用平台配置
--    - 注意：陪玩提现不需要俱乐部抽成，只使用平台抽成或个人配置
--    - 权限说明：ba_site_accompany.withdraw_rate 仅平台可修改，陪玩不可修改
-- 
-- 【积分来源】
-- 
-- 1. 下单后给予积分：
--    - 积分 = 实付金额 * 积分比例(Config配置,默认0.10表示10%)
--    - 使用 UserScoreLog 记录积分变动
-- 
-- 【商家端提现功能】
-- 
-- 1. 商家端收款账户管理：
--    - 商家可以在商家端添加、编辑、删除收款账户
--    - 支持微信和支付宝两种类型
--    - 可以设置默认收款账户
--    - 表：ba_site_merchant_payment_account
-- 
-- 2. 商家端申请提现：
--    - 商家可以在商家端申请提现（收益提现）
--    - 提现类型：withdraw_type='income'（收益提现）
--    - 目标类型：target_type='club'（俱乐部）
--    - 目标ID：target_id=俱乐部ID（ba_site_merchant.id）
--    - 用户ID：user_id=俱乐部关联的用户ID（ba_site_merchant.user_id）
--    - 使用表：ba_site_user_withdraw（复用现有提现表）
--    - 提现流程：
--      a. 商家在商家端填写提现金额、选择收款账户
--      b. 系统验证收款账户、可提现金额
--      c. 计算手续费：提现金额 * 抽成比例（比例使用小数，如0.05表示5%，俱乐部配置 > 平台配置）
--      d. 创建提现记录，状态为 pending（待审核）
--      e. 平台审核通过后，扣除俱乐部收益（ba_user.income_amount）
--      f. 打款后更新状态为 paid（已打款）
-- 
-- 3. 商家端提现列表：
--    - 商家可以在商家端查看自己的提现记录
--    - 筛选条件：target_type='club', target_id=当前俱乐部ID
-- 
-- 4. 权限说明：
--    - 商家端只能申请提现，不能审核
--    - 平台端可以审核商家端提现申请
--    - 商家端提现抽成比例（ba_site_merchant.withdraw_rate）仅平台可修改
-- 
-- =====================================================
