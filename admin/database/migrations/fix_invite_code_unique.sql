-- =====================================================
-- 修复 invite_code 唯一索引冲突问题
-- 问题：ba_user 表中 invite_code 字段有多个空字符串，导致唯一索引冲突
-- 解决方案：将空字符串更新为NULL，修改字段允许NULL
-- =====================================================

-- 步骤1：删除已存在的唯一索引（如果不存在会报错，可以忽略）
-- 如果报错 "Unknown key 'uk_invite_code'"，说明索引不存在，可以继续执行下一步
ALTER TABLE `ba_user` DROP INDEX `uk_invite_code`;

-- 步骤2：修改字段，允许NULL（如果字段已存在）
ALTER TABLE `ba_user` 
MODIFY COLUMN `invite_code` varchar(20) DEFAULT NULL COMMENT '邀请码(唯一)';

-- 步骤3：将现有空字符串更新为NULL（避免唯一索引冲突）
UPDATE `ba_user` SET `invite_code` = NULL WHERE `invite_code` = '';

-- 步骤4：重新添加唯一索引（NULL值不参与唯一性检查，所以多个NULL不会冲突）
ALTER TABLE `ba_user` ADD UNIQUE KEY `uk_invite_code` (`invite_code`);

-- 验证：检查是否还有空字符串（应该返回0）
-- SELECT COUNT(*) FROM `ba_user` WHERE `invite_code` = '';
