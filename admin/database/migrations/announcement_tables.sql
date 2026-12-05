-- ============================================
-- 平台公告相关数据表和菜单权限
-- ============================================

SET @nowTime = UNIX_TIMESTAMP();

-- ============================================
-- 1. 平台公告表
-- ============================================
CREATE TABLE IF NOT EXISTS `ba_site_announcement` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT '公告ID',
  `cover` varchar(255) NOT NULL DEFAULT '' COMMENT '封面图片',
  `title` varchar(200) NOT NULL DEFAULT '' COMMENT '公告标题',
  `detail` text COMMENT '公告详情(富文本)',
  `publish_time` bigint(16) unsigned DEFAULT NULL COMMENT '发布时间',
  `status` varchar(30) NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `weigh` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '权重(排序)',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `status` (`status`),
  KEY `publish_time` (`publish_time`),
  KEY `weigh` (`weigh`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='平台公告表';

-- ============================================
-- 2. 更新活动管理目录名称为"活动/公告"
-- ============================================
UPDATE `ba_admin_rule` 
SET `title` = '活动/公告' 
WHERE `id` = 2325 AND `type` = 'menu_dir';

-- ============================================
-- 3. 平台公告菜单权限 (ID: 2340-2346)
-- ============================================
-- 平台公告菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2340, 2325, 'menu', '平台公告', 'announcement/index', 'announcement/index', 'el-icon-Bell', 'tab', '/src/views/backend/announcement/index/index.vue', 1, 98, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 平台公告按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2341, 2340, 'button', '查看', 'announcement/index', @nowTime, @nowTime),
(2342, 2340, 'button', '添加', 'announcement/index/add', @nowTime, @nowTime),
(2343, 2340, 'button', '编辑', 'announcement/index/edit', @nowTime, @nowTime),
(2344, 2340, 'button', '删除', 'announcement/index/del', @nowTime, @nowTime),
(2345, 2340, 'button', '快速排序', 'announcement/index/sortable', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;
