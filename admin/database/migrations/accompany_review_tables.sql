-- 陪玩评价相关数据表

-- 评价标签表
CREATE TABLE IF NOT EXISTS `ba_site_review_tag` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `name` varchar(50) NOT NULL DEFAULT '' COMMENT '标签名称',
  `status` varchar(30) NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `weigh` int(10) NOT NULL DEFAULT '0' COMMENT '权重',
  `use_count` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '使用次数',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `status` (`status`),
  KEY `weigh` (`weigh`),
  KEY `use_count` (`use_count`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='评价标签表';

-- 用户评价陪玩表
CREATE TABLE IF NOT EXISTS `ba_site_accompany_review` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '用户ID(评价者)',
  `accompany_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '陪玩ID(被评价者)',
  `accompany_user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '陪玩用户ID(被评价者的用户ID,便于关联显示昵称)',
  `order_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '订单ID(可选,关联订单)',
  `rating` decimal(3,1) unsigned NOT NULL DEFAULT '5.0' COMMENT '评分(1-5分)',
  `content` text COMMENT '评价内容',
  `images` text COMMENT '图片(JSON数组,最多三张)',
  `audit_status` varchar(30) NOT NULL DEFAULT 'pending' COMMENT '审核状态:pending=待审核,pass=审核通过,reject=审核拒绝',
  `audit_remark` varchar(255) NOT NULL DEFAULT '' COMMENT '审核备注',
  `audit_time` bigint(16) unsigned DEFAULT NULL COMMENT '审核时间',
  `status` varchar(30) NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `accompany_id` (`accompany_id`),
  KEY `accompany_user_id` (`accompany_user_id`),
  KEY `order_id` (`order_id`),
  KEY `rating` (`rating`),
  KEY `audit_status` (`audit_status`),
  KEY `status` (`status`),
  KEY `create_time` (`create_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户评价陪玩表';

-- 评价标签关联表
CREATE TABLE IF NOT EXISTS `ba_site_review_tag_relation` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `review_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '评价ID',
  `tag_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '标签ID',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `review_tag` (`review_id`,`tag_id`),
  KEY `review_id` (`review_id`),
  KEY `tag_id` (`tag_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='评价标签关联表';
