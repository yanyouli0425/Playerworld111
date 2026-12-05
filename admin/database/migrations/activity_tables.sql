-- ============================================
-- 活动管理相关数据表
-- ============================================
-- 
-- ============================================
-- 业务逻辑说明
-- ============================================
-- 
-- 一、活动类型 (type)
-- 1. normal (普通活动)：无抽奖，纯报名活动，用于线下活动通知等
-- 2. lottery (抽奖活动)：活动结束后统一开奖，随机抽取中奖者
-- 3. guaranteed (百分百中奖)：统一开奖，所有报名者都中奖，按报名时间先后分配奖品
-- 
-- 二、活动范围 (scope)
-- 1. platform (平台活动)：后台管理员发布，merchant_id = 0
-- 2. club (俱乐部活动)：商家端发布，merchant_id = 俱乐部ID
-- 规则：平台只能发布平台活动，俱乐部只能发布俱乐部活动
-- 
-- 三、参与条件 (participation_type)
-- 1. direct (直接参与)：用户手动报名，填写姓名手机号
--    - 俱乐部活动只有这一种参与方式
-- 2. post_tag (发布指定标签的帖子)：【自动报名】
--    - 需设置 participation_tag_id（标签ID）
--    - 用户发布带有该标签的帖子时，系统自动将其加入活动报名
--    - 报名信息使用用户的昵称和手机号
-- 3. post_view (发布帖子达到指定浏览量)：【自动报名】
--    - 需设置 participation_view_count（浏览量要求）
--    - 用户的帖子浏览量达到指定数时，系统自动将其加入活动报名
--    - 报名信息使用用户的昵称和手机号
-- 
-- 四、奖励处理逻辑
-- 1. 普通活动 (normal)：
--    - 无奖励逻辑，纯报名管理
--    
-- 2. 抽奖活动 (lottery)：
--    - reward_quantity = 中奖名额（可中奖人数）
--    - 通过定时任务在统一开奖时间执行开奖
--    - 开奖时从报名用户中【随机抽取】reward_quantity 个中奖者
--    - 按奖励权重(weigh)从高到低分配奖品
--    
-- 3. 百分百中奖 (guaranteed)：
--    - reward_quantity = 奖品总数量
--    - granted_count = 已发放数量
--    - 通过定时任务在统一开奖时间执行开奖（与抽奖活动相同）
--    - 开奖时按报名时间先后顺序分配奖品，先报名者得高权重奖品
--    - 奖品按权重(weigh)从高到低依次分配
--    - 【重要】所有奖励数量总和必须 >= 预期报名人数，才能确保人人有奖
--    - 【建议】设置一个"参与奖"作为兜底，数量设置足够大（如9999）
--    - 示例：一等奖(数量2,权重100) + 二等奖(数量5,权重50) + 参与奖(数量9999,权重1)
-- 
-- 五、开奖时间配置
-- config表配置字段（需手动添加到ba_config表）：
--   字段名: activity_draw_time
--   分组: activity
--   注释: 活动统一开奖时间(格式:HH:mm:ss,如20:00:00)
--   示例值: 20:00:00
-- 
-- 六、开奖逻辑（定时任务执行）
-- 1. 定时任务每天在配置的开奖时间执行
-- 2. 查询所有 活动结束时间 <= 当前时间 且 is_drawn = 0 的活动
-- 3. 对于 lottery 活动：随机抽取中奖者
-- 4. 对于 guaranteed 活动：按报名时间顺序分配奖品给所有报名者
-- 5. 开奖完成后设置 is_drawn = 1，draw_time = 定时任务执行时间戳
-- 
-- 七、draw_time 字段说明
-- draw_time 记录的是定时任务执行开奖的实际时间戳，而非配置的开奖时间
-- 
-- ============================================

-- ============================================
-- 1. 活动主表
-- ============================================
CREATE TABLE IF NOT EXISTS `ba_site_activity` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT '活动ID',
  `type` varchar(30) NOT NULL DEFAULT 'normal' COMMENT '活动类型:normal=普通活动,lottery=抽奖活动,guaranteed=百分百中奖',
  `scope` varchar(30) NOT NULL DEFAULT 'platform' COMMENT '活动范围:platform=平台活动,club=俱乐部活动',
  `merchant_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '俱乐部ID(scope=club时必填,scope=platform时为0)',
  `cover` varchar(255) NOT NULL DEFAULT '' COMMENT '封面图片(文件URL)',
  `title` varchar(100) NOT NULL DEFAULT '' COMMENT '活动标题',
  `description` varchar(500) NOT NULL DEFAULT '' COMMENT '活动描述(非富文本)',
  `detail` text COMMENT '活动详情(富文本)',
  `start_time` bigint(16) unsigned DEFAULT NULL COMMENT '活动开始时间',
  `end_time` bigint(16) unsigned DEFAULT NULL COMMENT '活动结束时间',
  `is_drawn` tinyint(1) unsigned NOT NULL DEFAULT '0' COMMENT '是否已开奖:0=未开奖,1=已开奖',
  `draw_time` bigint(16) unsigned DEFAULT NULL COMMENT '开奖时间',
  `participation_type` varchar(30) NOT NULL DEFAULT 'direct' COMMENT '参与条件类型:direct=直接参与(报名),post_tag=发布指定标签的帖子,post_view=发布帖子达到指定浏览量',
  `participation_tag_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '参与条件-标签ID(participation_type=post_tag时有效)',
  `participation_view_count` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '参与条件-浏览量要求(participation_type=post_view时有效)',
  `status` varchar(30) NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `weigh` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '权重(排序)',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `type` (`type`),
  KEY `scope` (`scope`),
  KEY `merchant_id` (`merchant_id`),
  KEY `status` (`status`),
  KEY `is_drawn` (`is_drawn`),
  KEY `participation_type` (`participation_type`),
  KEY `start_time` (`start_time`),
  KEY `end_time` (`end_time`),
  KEY `weigh` (`weigh`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='活动主表';

-- ============================================
-- 2. 活动奖励表
-- ============================================
-- 奖励数量处理说明：
-- - lottery(抽奖): reward_quantity = 可中奖人数（从报名者中随机抽取）
-- - guaranteed(百分百): reward_quantity = 奖品总数量（按报名时间顺序分配）
-- - granted_count: 开奖后记录实际分配了多少份该奖品
-- ============================================
CREATE TABLE IF NOT EXISTS `ba_site_activity_reward` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT '奖励ID',
  `activity_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '活动ID',
  `reward_type` varchar(30) NOT NULL DEFAULT 'score' COMMENT '奖励类型:score=积分,gift=线下礼物,diamond=钻石',
  `reward_name` varchar(100) NOT NULL DEFAULT '' COMMENT '奖励名称(线下礼物时填写礼物名称,积分/钻石可为空)',
  `reward_value` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '奖励数值(积分数量/钻石数量,线下礼物时为0)',
  `reward_quantity` int(10) unsigned NOT NULL DEFAULT '1' COMMENT '奖励数量(抽奖:可中奖人数,百分百:奖品总数量)',
  `granted_count` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '已发放数量(开奖后记录实际分配的份数)',
  `weigh` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '权重(排序,数值越大越优先发放)',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `activity_id` (`activity_id`),
  KEY `reward_type` (`reward_type`),
  KEY `weigh` (`weigh`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='活动奖励表';

-- ============================================
-- 3. 活动报名表
-- ============================================
CREATE TABLE IF NOT EXISTS `ba_site_activity_registration` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT '报名ID',
  `activity_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '活动ID',
  `user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '用户ID',
  `name` varchar(50) NOT NULL DEFAULT '' COMMENT '姓名(报名时填写)',
  `mobile` varchar(20) NOT NULL DEFAULT '' COMMENT '手机号(报名时填写)',
  `is_winner` tinyint(1) unsigned NOT NULL DEFAULT '0' COMMENT '是否中奖:0=未中奖,1=已中奖',
  `reward_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '中奖奖励ID(中奖时关联ba_site_activity_reward.id)',
  `reward_type` varchar(30) NOT NULL DEFAULT '' COMMENT '中奖奖励类型(冗余字段,便于查询)',
  `reward_name` varchar(100) NOT NULL DEFAULT '' COMMENT '中奖奖励名称(冗余字段,便于查询)',
  `reward_value` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '中奖奖励数值(冗余字段,便于查询)',
  `grant_status` varchar(30) NOT NULL DEFAULT 'pending' COMMENT '发放状态:pending=待发放,success=已发放,failed=发放失败',
  `grant_time` bigint(16) unsigned DEFAULT NULL COMMENT '发放时间',
  `grant_remark` varchar(255) NOT NULL DEFAULT '' COMMENT '发放备注',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '报名时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `activity_user` (`activity_id`, `user_id`),
  KEY `activity_id` (`activity_id`),
  KEY `user_id` (`user_id`),
  KEY `is_winner` (`is_winner`),
  KEY `grant_status` (`grant_status`),
  KEY `create_time` (`create_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='活动报名表';

-- ============================================
-- 配置表字段说明（需手动添加到 ba_config 表）
-- ============================================
-- 字段名称: activity_draw_time
-- 分组(group): activity  
-- 标题(title): 活动统一开奖时间
-- 值(value): 20:00:00
-- 内容(content): {"type":"time","tip":"每日统一开奖时间，格式HH:mm:ss"}
-- 规则(rule): 
-- 扩展(extend): 
-- 允许删除(allow_del): 0
-- 权重(weigh): 0
-- 
-- SQL示例:
-- INSERT INTO `ba_config` (`name`, `group`, `title`, `tip`, `type`, `value`, `content`, `rule`, `extend`, `allow_del`, `weigh`) VALUES
-- ('activity_draw_time', 'activity', '活动统一开奖时间', '每日统一开奖时间，格式HH:mm:ss，如20:00:00', 'time', '20:00:00', '{}', '', '', 0, 0)
-- ON DUPLICATE KEY UPDATE `id`=`id`;
-- ============================================
