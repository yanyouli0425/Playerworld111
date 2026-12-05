-- ============================================
-- 玩法专区相关数据表
-- ============================================

-- ============================================
-- 1. 扩展轮播图表：支持玩法专区轮播图
-- ============================================
-- 说明：在现有 ba_site_banner 表基础上扩展，通过 position 和 link_type 支持玩法专区
ALTER TABLE `ba_site_banner`
  MODIFY COLUMN `position` varchar(20) NOT NULL DEFAULT 'home' COMMENT '位置:home=首页轮播,product=商品轮播,game_zone=玩法专区轮播',
  MODIFY COLUMN `link_type` varchar(20) NOT NULL DEFAULT 'none' COMMENT '链接类型:none=无链接,product=商品,post=帖子,merchant=商家,game=游戏,page=内部页面,game_zone=玩法专区';

-- ============================================
-- 2. 玩法专区分类表（后台管理）
-- ============================================
CREATE TABLE IF NOT EXISTS `ba_site_game_zone_category` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `name` varchar(50) NOT NULL DEFAULT '' COMMENT '分类名称',
  `status` varchar(30) NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `weigh` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '权重',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`),
  KEY `status` (`status`),
  KEY `weigh` (`weigh`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='玩法专区分类表';

-- ============================================
-- 3. 玩法专区表（核心表）
-- ============================================
CREATE TABLE IF NOT EXISTS `ba_site_game_zone` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `merchant_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '商家ID(发布者)',
  `category_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '玩法专区分类ID',
  `image` varchar(255) NOT NULL DEFAULT '' COMMENT '封面图片(文件URL)',
  `title` varchar(100) NOT NULL DEFAULT '' COMMENT '标题',
  `description` varchar(255) NOT NULL DEFAULT '' COMMENT '描述',
  `images` text COMMENT '轮播图(JSON数组,文件URL数组)',
  `game_category_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '游戏分类ID',
  `game_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '关联游戏ID',
  `price` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '价格(元)',
  `detail` text COMMENT '玩法详情(富文本)',
  `merchant_status` varchar(30) NOT NULL DEFAULT 'draft' COMMENT '上架状态:draft=草稿,online=上架,offline=下架',
  `audit_status` varchar(30) NOT NULL DEFAULT 'pending' COMMENT '审核状态:pending=待审核,pass=审核通过,reject=审核拒绝',
  `audit_remark` varchar(255) NOT NULL DEFAULT '' COMMENT '审核备注',
  `audit_time` bigint(16) unsigned DEFAULT NULL COMMENT '审核时间',
  `is_admin_top` tinyint(1) unsigned NOT NULL DEFAULT '0' COMMENT '后台是否置顶:0=否,1=是(在总玩法专区列表置顶)',
  `is_merchant_top` tinyint(1) unsigned NOT NULL DEFAULT '0' COMMENT '商家是否置顶:0=否,1=是(在商家玩法详情置顶)',
  `is_priority` tinyint(1) unsigned NOT NULL DEFAULT '0' COMMENT '是否优先展示:0=否,1=是(同一分类只有一个优先)',
  `view_count` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '浏览次数',
  `order_count` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '下单次数',
  `status` varchar(30) NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `merchant_id` (`merchant_id`),
  KEY `category_id` (`category_id`),
  KEY `game_category_id` (`game_category_id`),
  KEY `game_id` (`game_id`),
  KEY `merchant_status` (`merchant_status`),
  KEY `audit_status` (`audit_status`),
  KEY `is_admin_top` (`is_admin_top`),
  KEY `is_merchant_top` (`is_merchant_top`),
  KEY `is_priority` (`is_priority`),
  KEY `status` (`status`),
  KEY `category_priority` (`category_id`, `is_priority`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='玩法专区表';

-- ============================================
-- 4. 扩展陪玩订单表：支持玩法专区订单
-- ============================================
-- 说明：在现有 ba_site_accompany_order 表基础上扩展，通过 order_type 区分订单类型
ALTER TABLE `ba_site_accompany_order`
  ADD COLUMN `order_type` varchar(30) NOT NULL DEFAULT 'accompany' COMMENT '订单类型:accompany=陪玩订单,game_zone=玩法专区订单' AFTER `order_no`,
  ADD COLUMN `zone_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '玩法专区ID(order_type=game_zone时有效)' AFTER `order_type`,
  ADD COLUMN `gender_requirement` varchar(30) NOT NULL DEFAULT 'none' COMMENT '性别要求:none=不限,male=男,female=女(order_type=game_zone时有效)' AFTER `zone_id`,
  ADD INDEX `order_type` (`order_type`),
  ADD INDEX `zone_id` (`zone_id`);

-- ============================================
-- 5. 扩展陪玩评价表：支持玩法专区订单评价
-- ============================================
-- 说明：在现有 ba_site_accompany_review 表基础上扩展，通过 review_type 区分评价类型
ALTER TABLE `ba_site_accompany_review`
  ADD COLUMN `review_type` varchar(30) NOT NULL DEFAULT 'accompany' COMMENT '评价类型:accompany=陪玩评价,game_zone=玩法专区评价' AFTER `id`,
  ADD COLUMN `zone_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '玩法专区ID(review_type=game_zone时有效)' AFTER `review_type`,
  ADD INDEX `review_type` (`review_type`),
  ADD INDEX `zone_id` (`zone_id`);

-- ============================================
-- 说明：
-- 1. 轮播图表扩展：在现有 ba_site_banner 表基础上扩展
--    - position 新增值：game_zone=玩法专区轮播
--    - link_type 新增值：game_zone=玩法专区（link_value 存储玩法专区ID）
-- 2. 玩法专区分类：后台管理，用于分类管理玩法专区
-- 3. 玩法专区表：核心表，商家发布，后台审核上架
--    - images: 轮播图(JSON数组,文件URL数组)
--    - game_category_id: 游戏分类ID
--    - game_id: 关联游戏ID
--    - merchant_status: 商家上下架状态
--    - audit_status: 后台审核状态（审核通过后才能上架）
--    - is_admin_top: 后台置顶（在总列表置顶）
--    - is_merchant_top: 商家置顶（在商家详情置顶）
--    - is_priority: 优先展示（同一分类只有一个优先）
-- 4. 订单表扩展：通过 order_type 区分陪玩订单和玩法专区订单
--    - 玩法专区订单新增字段：zone_id, gender_requirement
-- 5. 评价表扩展：通过 review_type 区分陪玩评价和玩法专区评价
--    - 玩法专区评价新增字段：zone_id
-- ============================================
