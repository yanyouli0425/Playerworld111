-- ============================================
-- 保证金管理相关数据表
-- ============================================

-- ============================================
-- 1. 陪玩表：添加保证金字段
-- ============================================
ALTER TABLE `ba_site_accompany`
  ADD COLUMN `deposit` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '保证金(元)' AFTER `order_count`,
  ADD COLUMN `deposit_status` varchar(30) NOT NULL DEFAULT 'unpaid' COMMENT '保证金状态:unpaid=未缴纳,paid=已缴纳,insufficient=不足' AFTER `deposit`,
  ADD INDEX `deposit_status` (`deposit_status`);

-- ============================================
-- 2. 俱乐部表：添加保证金字段
-- ============================================
ALTER TABLE `ba_site_merchant`
  ADD COLUMN `deposit` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '保证金(元)' AFTER `is_complete`,
  ADD COLUMN `deposit_status` varchar(30) NOT NULL DEFAULT 'unpaid' COMMENT '保证金状态:unpaid=未缴纳,paid=已缴纳,insufficient=不足' AFTER `deposit`,
  ADD INDEX `deposit_status` (`deposit_status`);

-- ============================================
-- 3. 保证金记录表
-- ============================================
CREATE TABLE IF NOT EXISTS `ba_site_deposit_log` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '用户ID',
  `target_type` varchar(30) NOT NULL DEFAULT 'accompany' COMMENT '目标类型:accompany=陪玩,club=俱乐部',
  `target_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '目标ID(陪玩ID或俱乐部ID)',
  `type` varchar(30) NOT NULL DEFAULT 'pay' COMMENT '操作类型:pay=缴纳,deduct=扣除,withdraw=提现,refund=退款',
  `amount` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '金额(正数为增加,负数为减少)',
  `before` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '操作前保证金',
  `after` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '操作后保证金',
  `relation_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '关联ID(充值订单ID、投诉ID、提现ID等)',
  `memo` varchar(255) NOT NULL DEFAULT '' COMMENT '备注',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `target_type` (`target_type`),
  KEY `target_id` (`target_id`),
  KEY `type` (`type`),
  KEY `relation_id` (`relation_id`),
  KEY `user_target` (`user_id`, `target_type`, `target_id`),
  KEY `create_time` (`create_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='保证金记录表';

-- ============================================
-- 4. 修改充值订单表：支持保证金充值
-- ============================================
-- 说明：在现有 ba_site_user_recharge_order 表基础上扩展，支持保证金充值
ALTER TABLE `ba_site_user_recharge_order`
  MODIFY COLUMN `recharge_type` varchar(30) NOT NULL DEFAULT 'diamond' COMMENT '充值类型:diamond=钻石充值,deposit_accompany=陪玩保证金充值,deposit_club=俱乐部保证金充值',
  ADD COLUMN `target_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '目标ID(保证金充值时关联陪玩ID或俱乐部ID)' AFTER `package_id`,
  ADD KEY `target_id` (`target_id`);

-- ============================================
-- 5. 扩展提现表：支持收益提现和保证金提现（陪玩/俱乐部）
-- ============================================
-- 说明：在现有 ba_site_user_withdraw 表基础上扩展，支持：
-- 1. 收益提现：陪玩收益提现、俱乐部收益提现
-- 2. 保证金提现：陪玩保证金提现、俱乐部保证金提现
ALTER TABLE `ba_site_user_withdraw`
  ADD COLUMN `withdraw_type` varchar(30) NOT NULL DEFAULT 'income' COMMENT '提现类型:income=收益提现,deposit=保证金提现' AFTER `id`,
  ADD COLUMN `target_type` varchar(30) NOT NULL DEFAULT '' COMMENT '目标类型:accompany=陪玩,club=俱乐部,user=普通用户(收益提现)' AFTER `withdraw_type`,
  ADD COLUMN `target_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '目标ID(陪玩ID或俱乐部ID,普通用户收益提现时为0)' AFTER `target_type`,
  ADD KEY `withdraw_type` (`withdraw_type`),
  ADD KEY `target_type` (`target_type`),
  ADD KEY `target_id` (`target_id`),
  ADD KEY `withdraw_target` (`withdraw_type`, `target_type`, `target_id`);

-- ============================================
-- 6. 系统配置表：添加保证金配置项
-- ============================================
-- 说明：在config表中添加保证金配置（需要在后台配置中添加）
-- 配置项名称：
-- - deposit_accompany_amount: 陪玩保证金金额(元)
-- - deposit_club_amount: 俱乐部保证金金额(元)
-- 
-- 示例SQL（需要在后台配置中添加，这里仅作说明）：
-- INSERT INTO `config` (`name`, `group`, `title`, `type`, `value`, `rule`, `weigh`) VALUES
-- ('deposit_accompany_amount', 'deposit', '陪玩保证金金额', 'number', '500.00', 'required|float|>=:0', 100),
-- ('deposit_club_amount', 'deposit', '俱乐部保证金金额', 'number', '1000.00', 'required|float|>=:0', 99);

-- ============================================
-- 说明：
-- 1. 陪玩表：添加 deposit(保证金) 和 deposit_status(保证金状态) 字段
-- 2. 俱乐部表：添加 deposit(保证金) 和 deposit_status(保证金状态) 字段
-- 3. 保证金记录表：记录所有保证金操作（缴纳、扣除、提现、退款）
-- 4. 充值订单表：扩展 recharge_type，支持陪玩保证金充值和俱乐部保证金充值
-- 5. 提现表：扩展 withdraw_type，支持收益提现和保证金提现
--    - 保证金提现时，手续费为0（fee=0, actual_amount=amount）
--    - 需要添加 target_type 和 target_id 字段关联陪玩或俱乐部
-- 6. 系统配置表：在后台配置中添加陪玩保证金和俱乐部保证金的金额配置
-- 
-- 业务逻辑说明：
-- - 陪玩/俱乐部认证通过后，需要先缴纳保证金才能正常接单/操作
-- - 陪玩：如果保证金不足，无法进行接单操作
-- - 俱乐部：如果保证金不足，给用户提示，并不可继续操作
-- - 投诉管理中，可以自定义扣除保证金
-- - 保证金可以通过充值订单表进行充值（与钻石充值共用同一张表）
-- - 保证金可以申请提现，手续费为0，通过提现表统一管理
-- 
-- 提现类型说明：
-- 1. 收益提现（withdraw_type='income'）：
--    - 普通用户收益提现：target_type='user', target_id=0, 从 user.income_amount 扣除
--    - 陪玩收益提现：target_type='accompany', target_id=陪玩ID, 从 user.income_amount 扣除（陪玩收益也是用户收益）
--    - 俱乐部收益提现：target_type='club', target_id=俱乐部ID, 从 user.income_amount 扣除（俱乐部收益也是用户收益）
-- 2. 保证金提现（withdraw_type='deposit'）：
--    - 陪玩保证金提现：target_type='accompany', target_id=陪玩ID, 从 ba_site_accompany.deposit 扣除，手续费=0
--    - 俱乐部保证金提现：target_type='club', target_id=俱乐部ID, 从 ba_site_merchant.deposit 扣除，手续费=0
-- 
-- 需要修改的代码文件：
-- 1. 提现接口：app/api/controller/Income.php - 添加收益提现和保证金提现逻辑（支持陪玩/俱乐部）
-- 2. 提现服务：app/common/service/IncomeService.php - 修改提现方法，支持陪玩/俱乐部收益和保证金提现
-- 3. 提现模型：app/admin/model/user/Withdraw.php - 添加关联关系（关联陪玩表、俱乐部表）
-- 4. 提现表单：web/src/views/backend/user/withdraw/popupForm.vue - 添加提现类型和目标类型选择
-- 5. 提现列表：web/src/views/backend/user/withdraw/index.vue - 显示提现类型和目标信息
-- 6. 前端提现表单：web/src/views/frontend/user/account/withdraw.vue - 添加收益提现和保证金提现选项
-- ============================================
