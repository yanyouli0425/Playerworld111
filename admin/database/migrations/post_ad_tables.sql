-- 用户帖子动态和广告管理数据表
-- 表前缀: ba_site_

-- 帖子表
CREATE TABLE IF NOT EXISTS `ba_site_post` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '用户ID',
  `title` varchar(100) NOT NULL DEFAULT '' COMMENT '标题',
  `content` text COMMENT '内容(非富文本)',
  `images` text COMMENT '图片(JSON数组,最多三张)',
  `audit_status` varchar(30) NOT NULL DEFAULT 'pending' COMMENT '审核状态:pending=待审核,pass=审核通过,reject=审核拒绝',
  `status` varchar(30) NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `view_count` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '浏览量',
  `like_count` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '点赞数',
  `comment_count` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '评论数',
  `collect_count` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '收藏数',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `audit_status` (`audit_status`),
  KEY `status` (`status`),
  KEY `create_time` (`create_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='帖子表';

-- 帖子标签关联表
CREATE TABLE IF NOT EXISTS `ba_site_post_tag` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `post_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '帖子ID',
  `tag_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '标签ID(用户自定义标签)',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  PRIMARY KEY (`id`),
  KEY `post_id` (`post_id`),
  KEY `tag_id` (`tag_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='帖子标签关联表';

-- 用户自定义标签表(需要后台审核)
CREATE TABLE IF NOT EXISTS `ba_site_post_user_tag` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '用户ID',
  `name` varchar(50) NOT NULL DEFAULT '' COMMENT '标签名称',
  `audit_status` varchar(30) NOT NULL DEFAULT 'pending' COMMENT '审核状态:pending=待审核,pass=审核通过,reject=审核拒绝',
  `use_count` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '使用次数',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `audit_status` (`audit_status`),
  KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户自定义标签表';

-- 广告表
CREATE TABLE IF NOT EXISTS `ba_site_ad` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `title` varchar(100) NOT NULL DEFAULT '' COMMENT '标题',
  `image` varchar(255) NOT NULL DEFAULT '' COMMENT '图片',
  `content` text COMMENT '详情内容',
  `link_type` varchar(20) NOT NULL DEFAULT 'none' COMMENT '链接类型:none=无链接,product=商品,post=帖子,merchant=商家,game=游戏,page=内部页面',
  `link_value` varchar(255) NOT NULL DEFAULT '' COMMENT '链接值(商品/帖子/商家/游戏ID或内部页面路径)',
  `status` varchar(30) NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `weigh` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '排序',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `link_type` (`link_type`),
  KEY `status` (`status`),
  KEY `weigh` (`weigh`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='广告表';

-- 帖子评论表
CREATE TABLE IF NOT EXISTS `ba_site_post_comment` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `post_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '帖子ID',
  `user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '用户ID',
  `pid` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '父评论ID(0=一级评论)',
  `content` text COMMENT '评论内容(非富文本)',
  `audit_status` varchar(30) NOT NULL DEFAULT 'pending' COMMENT '审核状态:pending=待审核,pass=审核通过,reject=审核拒绝',
  `status` varchar(30) NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `post_id` (`post_id`),
  KEY `user_id` (`user_id`),
  KEY `pid` (`pid`),
  KEY `audit_status` (`audit_status`),
  KEY `status` (`status`),
  KEY `create_time` (`create_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='帖子评论表';

-- 用户点赞表
CREATE TABLE IF NOT EXISTS `ba_site_user_like` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `type` varchar(50) NOT NULL DEFAULT 'post' COMMENT '类型:post=帖子',
  `relation_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '关联ID(如帖子ID等)',
  `user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '用户ID',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `type_relation_user` (`type`,`relation_id`,`user_id`),
  KEY `type` (`type`),
  KEY `relation_id` (`relation_id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户点赞表';

-- 用户收藏表
CREATE TABLE IF NOT EXISTS `ba_site_user_collect` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `type` varchar(50) NOT NULL DEFAULT 'post' COMMENT '类型:post=帖子',
  `relation_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '关联ID(如帖子ID等)',
  `user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '用户ID',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `type_relation_user` (`type`,`relation_id`,`user_id`),
  KEY `type` (`type`),
  KEY `relation_id` (`relation_id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户收藏表';

-- 用户关注表
CREATE TABLE IF NOT EXISTS `ba_site_user_follow` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '用户ID(关注者)',
  `follow_user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '被关注用户ID',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_follow` (`user_id`,`follow_user_id`),
  KEY `user_id` (`user_id`),
  KEY `follow_user_id` (`follow_user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户关注表';

-- 插入菜单权限数据
SET @nowTime = UNIX_TIMESTAMP();

-- 1. 帖子管理目录
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2400, 0, 'menu_dir', '帖子管理', 'post', 'post', 'el-icon-Document', 70, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 2. 帖子管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2401, 2400, 'menu', '帖子管理', 'post/index', 'post/index', 'el-icon-Document', 'tab', '/src/views/backend/post/post/index.vue', 1, 99, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 帖子管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2402, 2401, 'button', '查看', 'post/index', @nowTime, @nowTime),
(2403, 2401, 'button', '添加', 'post/index/add', @nowTime, @nowTime),
(2404, 2401, 'button', '编辑', 'post/index/edit', @nowTime, @nowTime),
(2405, 2401, 'button', '删除', 'post/index/del', @nowTime, @nowTime),
(2406, 2401, 'button', '审核', 'post/index/audit', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 3. 评论管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2407, 2400, 'menu', '评论管理', 'post/comment', 'post/comment', 'el-icon-ChatLineRound', 'tab', '/src/views/backend/post/comment/index.vue', 1, 98, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 评论管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2408, 2407, 'button', '查看', 'post/comment/index', @nowTime, @nowTime),
(2409, 2407, 'button', '审核', 'post/comment/audit', @nowTime, @nowTime),
(2410, 2407, 'button', '删除', 'post/comment/del', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 4. 用户标签管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2411, 2400, 'menu', '用户标签管理', 'post/userTag', 'post/userTag', 'el-icon-CollectionTag', 'tab', '/src/views/backend/post/userTag/index.vue', 1, 97, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 用户标签管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2412, 2411, 'button', '查看', 'post/userTag/index', @nowTime, @nowTime),
(2413, 2411, 'button', '添加', 'post/userTag/add', @nowTime, @nowTime),
(2414, 2411, 'button', '编辑', 'post/userTag/edit', @nowTime, @nowTime),
(2415, 2411, 'button', '删除', 'post/userTag/del', @nowTime, @nowTime),
(2416, 2411, 'button', '审核', 'post/userTag/audit', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 5. 广告管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2417, 2400, 'menu', '广告管理', 'ad', 'ad', 'el-icon-Promotion', 'tab', '/src/views/backend/ad/index.vue', 1, 96, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 广告管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2418, 2417, 'button', '查看', 'ad/index', @nowTime, @nowTime),
(2419, 2417, 'button', '添加', 'ad/index/add', @nowTime, @nowTime),
(2420, 2417, 'button', '编辑', 'ad/index/edit', @nowTime, @nowTime),
(2421, 2417, 'button', '删除', 'ad/index/del', @nowTime, @nowTime),
(2422, 2417, 'button', '快速排序', 'ad/index/sortable', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 系统配置说明
-- 需要在系统配置表(ba_config)中添加以下配置项:
-- name: post_ad_count
-- group: post
-- title: 帖子中插入广告数量
-- tip: 帖子列表中随机插入的广告数量(0=不插入)
-- type: number
-- value: 3
-- rule: integer|between:0,10
