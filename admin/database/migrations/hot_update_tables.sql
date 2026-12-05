-- ============================================
-- 热更新版本管理表与菜单权限
-- ============================================

SET @nowTime = UNIX_TIMESTAMP();

-- ============================================
-- 1. 热更新版本表
-- ============================================
CREATE TABLE IF NOT EXISTS `ba_site_hot_update_versions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `version` varchar(50) NOT NULL DEFAULT '' COMMENT '版本号',
  `is_force` tinyint(1) unsigned NOT NULL DEFAULT '0' COMMENT '是否强制更新:0否,1是',
  `update_desc` text COMMENT '更新描述',
  `wgt_file` varchar(255) NOT NULL DEFAULT '' COMMENT 'wgt文件路径',
  `status` varchar(30) NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `is_latest` tinyint(1) unsigned NOT NULL DEFAULT '0' COMMENT '是否最新版本:0否,1是',
  `publish_time` bigint(16) unsigned DEFAULT NULL COMMENT '发布时间',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_version` (`version`),
  KEY `idx_status_latest` (`status`,`is_latest`),
  KEY `idx_publish_time` (`publish_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='热更新版本表';

-- ============================================
-- 2. 后台菜单与按钮权限
-- ============================================
INSERT INTO `ba_admin_rule` (`pid`, `type`, `title`, `name`, `path`, `icon`, `weigh`, `status`, `update_time`, `create_time`)
SELECT 0, 'menu_dir', '版本管理', 'hotUpdate', 'hotUpdate', 'el-icon-Refresh', 58, '1', @nowTime, @nowTime
WHERE NOT EXISTS (
    SELECT 1 FROM `ba_admin_rule` WHERE `name` = 'hotUpdate' LIMIT 1
);

INSERT INTO `ba_admin_rule` (`pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`)
SELECT
    d.`id`,
    'menu',
    '热更新管理',
    'hotUpdate/version/index',
    'hotUpdate/version/index',
    'el-icon-Upload',
    'tab',
    '/src/views/backend/hotUpdate/version/index.vue',
    1,
    99,
    '1',
    @nowTime,
    @nowTime
FROM `ba_admin_rule` d
WHERE d.`name` = 'hotUpdate'
  AND NOT EXISTS (
      SELECT 1 FROM `ba_admin_rule` WHERE `name` = 'hotUpdate/version/index' LIMIT 1
  )
LIMIT 1;

INSERT INTO `ba_admin_rule` (`pid`, `type`, `title`, `name`, `update_time`, `create_time`)
SELECT m.`id`, 'button', '查看', 'hotUpdate/version/index', @nowTime, @nowTime
FROM `ba_admin_rule` m
WHERE m.`name` = 'hotUpdate/version/index'
  AND NOT EXISTS (
      SELECT 1 FROM `ba_admin_rule` WHERE `name` = 'hotUpdate/version/index' AND `type` = 'button' LIMIT 1
  )
LIMIT 1;

INSERT INTO `ba_admin_rule` (`pid`, `type`, `title`, `name`, `update_time`, `create_time`)
SELECT m.`id`, 'button', '添加', 'hotUpdate/version/index/add', @nowTime, @nowTime
FROM `ba_admin_rule` m
WHERE m.`name` = 'hotUpdate/version/index'
  AND NOT EXISTS (
      SELECT 1 FROM `ba_admin_rule` WHERE `name` = 'hotUpdate/version/index/add' LIMIT 1
  )
LIMIT 1;

INSERT INTO `ba_admin_rule` (`pid`, `type`, `title`, `name`, `update_time`, `create_time`)
SELECT m.`id`, 'button', '编辑', 'hotUpdate/version/index/edit', @nowTime, @nowTime
FROM `ba_admin_rule` m
WHERE m.`name` = 'hotUpdate/version/index'
  AND NOT EXISTS (
      SELECT 1 FROM `ba_admin_rule` WHERE `name` = 'hotUpdate/version/index/edit' LIMIT 1
  )
LIMIT 1;

INSERT INTO `ba_admin_rule` (`pid`, `type`, `title`, `name`, `update_time`, `create_time`)
SELECT m.`id`, 'button', '删除', 'hotUpdate/version/index/del', @nowTime, @nowTime
FROM `ba_admin_rule` m
WHERE m.`name` = 'hotUpdate/version/index'
  AND NOT EXISTS (
      SELECT 1 FROM `ba_admin_rule` WHERE `name` = 'hotUpdate/version/index/del' LIMIT 1
  )
LIMIT 1;

INSERT INTO `ba_admin_rule` (`pid`, `type`, `title`, `name`, `update_time`, `create_time`)
SELECT m.`id`, 'button', '设为最新', 'hotUpdate/version/index/setLatest', @nowTime, @nowTime
FROM `ba_admin_rule` m
WHERE m.`name` = 'hotUpdate/version/index'
  AND NOT EXISTS (
      SELECT 1 FROM `ba_admin_rule` WHERE `name` = 'hotUpdate/version/index/setLatest' LIMIT 1
  )
LIMIT 1;
