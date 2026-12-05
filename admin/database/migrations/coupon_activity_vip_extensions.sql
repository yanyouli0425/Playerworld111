-- 优惠券活动扩展字段（VIP发券/自然日有效期/幂等）
-- 兼容 MySQL 5.7/8.0（不使用 ADD COLUMN IF NOT EXISTS）

SET @db_name = DATABASE();

-- ba_site_coupon.validity_mode
SET @sql = (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE `ba_site_coupon` ADD COLUMN `validity_mode` varchar(30) NOT NULL DEFAULT ''fixed_range'' COMMENT ''有效期模式:fixed_range=固定时间,natural_day=自然日'' AFTER `valid_end_time`',
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db_name
      AND TABLE_NAME = 'ba_site_coupon'
      AND COLUMN_NAME = 'validity_mode'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ba_site_coupon.valid_natural_days
SET @sql = (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE `ba_site_coupon` ADD COLUMN `valid_natural_days` int(10) unsigned NOT NULL DEFAULT ''0'' COMMENT ''自然日有效天数(>0时生效，按领取日计算到第N天23:59:59)'' AFTER `validity_mode`',
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db_name
      AND TABLE_NAME = 'ba_site_coupon'
      AND COLUMN_NAME = 'valid_natural_days'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ba_site_coupon_activity.target_vip_ids
SET @sql = (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE `ba_site_coupon_activity` ADD COLUMN `target_vip_ids` varchar(500) NOT NULL DEFAULT '''' COMMENT ''目标VIP卡ID列表(逗号分隔)'' AFTER `limit_str`',
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db_name
      AND TABLE_NAME = 'ba_site_coupon_activity'
      AND COLUMN_NAME = 'target_vip_ids'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ba_site_coupon_activity.monthly_issue_enabled
SET @sql = (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE `ba_site_coupon_activity` ADD COLUMN `monthly_issue_enabled` tinyint(1) unsigned NOT NULL DEFAULT ''0'' COMMENT ''是否开启按购买日期每月发券'' AFTER `target_vip_ids`',
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db_name
      AND TABLE_NAME = 'ba_site_coupon_activity'
      AND COLUMN_NAME = 'monthly_issue_enabled'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ba_site_coupon_activity.once_dispatched
SET @sql = (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE `ba_site_coupon_activity` ADD COLUMN `once_dispatched` tinyint(1) unsigned NOT NULL DEFAULT ''0'' COMMENT ''一次性活动是否已发放'' AFTER `monthly_issue_enabled`',
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db_name
      AND TABLE_NAME = 'ba_site_coupon_activity'
      AND COLUMN_NAME = 'once_dispatched'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ba_site_coupon_activity.last_dispatch_time
SET @sql = (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE `ba_site_coupon_activity` ADD COLUMN `last_dispatch_time` bigint(16) unsigned NOT NULL DEFAULT ''0'' COMMENT ''最近发放时间'' AFTER `once_dispatched`',
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db_name
      AND TABLE_NAME = 'ba_site_coupon_activity'
      AND COLUMN_NAME = 'last_dispatch_time'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ba_site_user_coupon.issue_source
SET @sql = (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE `ba_site_user_coupon` ADD COLUMN `issue_source` varchar(30) NOT NULL DEFAULT ''activity'' COMMENT ''发放来源:activity,vip_pay,manual,cron'' AFTER `expire_time`',
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db_name
      AND TABLE_NAME = 'ba_site_user_coupon'
      AND COLUMN_NAME = 'issue_source'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ba_site_user_coupon.valid_start_time
SET @sql = (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE `ba_site_user_coupon` ADD COLUMN `valid_start_time` bigint(16) unsigned NOT NULL DEFAULT ''0'' COMMENT ''生效开始时间(0表示按领取时间生效)'' AFTER `obtain_time`',
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db_name
      AND TABLE_NAME = 'ba_site_user_coupon'
      AND COLUMN_NAME = 'valid_start_time'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ba_site_user_coupon.issue_key
SET @sql = (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE `ba_site_user_coupon` ADD COLUMN `issue_key` varchar(100) NOT NULL DEFAULT '''' COMMENT ''发放幂等键(活动ID+用户ID+周期键)'' AFTER `issue_source`',
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db_name
      AND TABLE_NAME = 'ba_site_user_coupon'
      AND COLUMN_NAME = 'issue_key'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 索引：idx_site_user_coupon_valid_start_time
SET @sql = (
    SELECT IF(
        COUNT(*) = 0,
        'CREATE INDEX `idx_site_user_coupon_valid_start_time` ON `ba_site_user_coupon` (`valid_start_time`)',
        'SELECT 1'
    )
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = @db_name
      AND TABLE_NAME = 'ba_site_user_coupon'
      AND INDEX_NAME = 'idx_site_user_coupon_valid_start_time'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 索引：idx_site_user_coupon_issue_source
SET @sql = (
    SELECT IF(
        COUNT(*) = 0,
        'CREATE INDEX `idx_site_user_coupon_issue_source` ON `ba_site_user_coupon` (`issue_source`)',
        'SELECT 1'
    )
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = @db_name
      AND TABLE_NAME = 'ba_site_user_coupon'
      AND INDEX_NAME = 'idx_site_user_coupon_issue_source'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 索引：idx_site_user_coupon_issue_key
SET @sql = (
    SELECT IF(
        COUNT(*) = 0,
        'CREATE INDEX `idx_site_user_coupon_issue_key` ON `ba_site_user_coupon` (`issue_key`)',
        'SELECT 1'
    )
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = @db_name
      AND TABLE_NAME = 'ba_site_user_coupon'
      AND INDEX_NAME = 'idx_site_user_coupon_issue_key'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
