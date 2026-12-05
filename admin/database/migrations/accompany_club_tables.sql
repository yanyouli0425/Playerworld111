-- =====================================================
-- 陪玩入驻俱乐部 数据表设计
-- 创建时间: 2026-01-21
-- =====================================================

-- -----------------------------------------------------
-- 1. 陪玩俱乐部关系表 ba_accompany_club
-- 用途：记录陪玩与俱乐部的关系（申请、入驻、退出等）
-- 设计要点：
--   - 每个陪玩只能属于一个俱乐部（通过业务逻辑控制）
--   - 记录申请状态和成员状态
--   - 支持申请、审核、退出、踢出等操作
-- -----------------------------------------------------
DROP TABLE IF EXISTS `ba_accompany_club`;
CREATE TABLE `ba_accompany_club` (
    `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
    `user_id` int(11) UNSIGNED NOT NULL DEFAULT 0 COMMENT '用户ID（陪玩）',
    `merchant_id` int(11) UNSIGNED NOT NULL DEFAULT 0 COMMENT '俱乐部ID（商家ID）',
    
    -- 申请相关
    `apply_status` enum('pending','pass','reject') NOT NULL DEFAULT 'pending' COMMENT '申请状态：pending=待审核,pass=通过,reject=驳回',
    `apply_time` int(10) UNSIGNED NOT NULL DEFAULT 0 COMMENT '申请时间',
    `apply_remark` varchar(500) NOT NULL DEFAULT '' COMMENT '申请备注/自我介绍',
    
    -- 审核相关
    `audit_time` int(10) UNSIGNED DEFAULT NULL COMMENT '审核时间',
    `audit_remark` varchar(500) NOT NULL DEFAULT '' COMMENT '审核备注（驳回原因等）',
    
    -- 成员状态
    `member_status` enum('none','active','left','kicked') NOT NULL DEFAULT 'none' COMMENT '成员状态：none=非成员,active=正常,left=主动退出,kicked=被踢出',
    `join_time` int(10) UNSIGNED DEFAULT NULL COMMENT '入驻时间（审核通过时间）',
    `leave_time` int(10) UNSIGNED DEFAULT NULL COMMENT '离开时间（退出/踢出时间）',
    `leave_reason` varchar(500) NOT NULL DEFAULT '' COMMENT '离开原因',
    
    -- 通用字段
    `create_time` int(10) UNSIGNED DEFAULT NULL COMMENT '创建时间',
    `update_time` int(10) UNSIGNED DEFAULT NULL COMMENT '更新时间',
    
    PRIMARY KEY (`id`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_merchant_id` (`merchant_id`),
    KEY `idx_apply_status` (`apply_status`),
    KEY `idx_member_status` (`member_status`),
    UNIQUE KEY `uk_user_merchant` (`user_id`, `merchant_id`) COMMENT '同一用户对同一俱乐部只有一条记录'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='陪玩俱乐部关系表';

-- -----------------------------------------------------
-- 2. 为用户表添加当前俱乐部字段（用于快速查询当前所属俱乐部）
-- -----------------------------------------------------
ALTER TABLE `ba_user` ADD COLUMN `club_id` int(11) UNSIGNED NOT NULL DEFAULT 0 COMMENT '所属俱乐部ID（商家ID）' AFTER `is_accompany`;
ALTER TABLE `ba_user` ADD KEY `idx_club_id` (`club_id`);

-- =====================================================
-- 字段说明与业务逻辑
-- =====================================================
-- 
-- 【状态流转说明】
-- 
-- 1. 申请入驻流程：
--    陪玩申请 → apply_status=pending, member_status=none
--    俱乐部通过 → apply_status=pass, member_status=active, join_time=当前时间
--    俱乐部驳回 → apply_status=reject, member_status=none
-- 
-- 2. 退出俱乐部：
--    陪玩主动退出 → member_status=left, leave_time=当前时间
--    俱乐部踢出 → member_status=kicked, leave_time=当前时间
-- 
-- 3. 重新申请：
--    如果陪玩退出/被踢后想重新加入同一俱乐部，可更新原记录
--    apply_status=pending, member_status=none, apply_time=当前时间
-- 
-- 【业务规则】
-- 
-- 1. 每个陪玩同一时间只能属于一个俱乐部
--    - 申请时检查：是否有 member_status=active 的记录
--    - 如果已在其他俱乐部，需先退出才能申请新俱乐部
-- 
-- 2. 申请限制
--    - 同一俱乐部有待审核申请时，不能重复申请
--    - 被驳回后可以重新申请
-- 
-- 3. 俱乐部权限
--    - 只能查看和操作自己俱乐部的申请
--    - 可以踢出自己俱乐部的成员
-- 
-- =====================================================
