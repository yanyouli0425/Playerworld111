-- ============================================
-- 快速下单（扣单）相关数据表
-- 创建时间: 2026-01-28
-- ============================================

-- 扣单表
CREATE TABLE IF NOT EXISTS `ba_site_withhold_order` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '用户ID(下单用户)',
  `game_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '游戏ID',
  `gender_requirement` varchar(30) NOT NULL DEFAULT 'none' COMMENT '性别要求:none=不限,male=男,female=女',
  `type_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '陪玩类型ID',
  `min_price` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '最低单价(元)',
  `max_price` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '最高单价(元)',
  `price_unit` varchar(30) NOT NULL DEFAULT 'hour' COMMENT '价格单位:hour=小时,round=局数',
  `duration` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '服务时长(小时数或局数)',
  `requirement` text COMMENT '其他要求(备注)',
  `status` varchar(30) NOT NULL DEFAULT 'active' COMMENT '状态:active=进行中,closed=已关闭,ordered=已下单',
  `order_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '关联订单ID(如果选择了陪玩下单)',
  `close_time` bigint(16) unsigned DEFAULT NULL COMMENT '关闭时间',
  `order_time` bigint(16) unsigned DEFAULT NULL COMMENT '下单时间',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_game_id` (`game_id`),
  KEY `idx_type_id` (`type_id`),
  KEY `idx_status` (`status`),
  KEY `idx_create_time` (`create_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='扣单表';

-- 扣单陪玩响应表
CREATE TABLE IF NOT EXISTS `ba_site_withhold_response` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `withhold_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '扣单ID',
  `accompany_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '陪玩ID',
  `accompany_user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '陪玩用户ID',
  `game_card_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '游戏名片ID(用于回推时显示陪玩信息)',
  `status` varchar(30) NOT NULL DEFAULT 'responded' COMMENT '状态:responded=已响应,selected=已选择,closed=已关闭',
  `respond_time` bigint(16) unsigned DEFAULT NULL COMMENT '响应时间',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_withhold_accompany` (`withhold_id`,`accompany_id`),
  KEY `idx_withhold_id` (`withhold_id`),
  KEY `idx_accompany_id` (`accompany_id`),
  KEY `idx_accompany_user_id` (`accompany_user_id`),
  KEY `idx_status` (`status`),
  KEY `idx_respond_time` (`respond_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='扣单陪玩响应表';

-- ============================================
-- 业务逻辑说明
-- ============================================
-- 
-- 1. 扣单流程：
--    a) 用户填写扣单信息（游戏、性别、陪玩类型、价格范围、时长、备注）
--    b) 点击扣单，创建扣单记录（status=active）
--    c) 系统查询符合条件的陪玩（游戏、性别、类型、价格范围匹配）
--    d) 通过GoEasy推送扣单信息给所有符合条件的陪玩
--       - senderId固定为: withhold
--       - 推送内容: 游戏头像+名称+陪玩类型+服务价格范围+服务时长+其他要求
-- 
-- 2. 陪玩响应流程：
--    a) 陪玩收到扣单推送，点击"扣单"按钮（表示有意愿接单）
--    b) 创建扣单响应记录（status=responded）
--    c) 通过GoEasy回推信息给用户
--       - senderId固定为: withhold_response（新定义）
--       - 回推内容: 陪玩游戏卡片信息+昵称+评分+年龄+性别+价格单位
-- 
-- 3. 扣单状态管理：
--    a) active（进行中）: 扣单创建后的初始状态，陪玩可以响应
--    b) closed（已关闭）: 用户主动关闭扣单，或超时自动关闭
--    c) ordered（已下单）: 用户选择了某个陪玩并下单
-- 
-- 4. 扣单关闭后的处理：
--    a) 扣单状态变为closed
--    b) 通过GoEasy推送状态更新给已响应的陪玩
--    c) 陪玩端显示"已关闭"，无法再点击扣单按钮
--    d) 实现方式：GoEasy支持自定义消息类型，可以通过消息类型区分状态
--       例如：type='withhold_status_update', payload={'withhold_id':xxx, 'status':'closed'}
-- 
-- 5. 用户选择陪玩下单：
--    a) 用户从响应列表中选择某个陪玩
--    b) 更新扣单响应状态为selected（已选择）
--    c) 创建正常订单（关联扣单ID: withhold_id）
--    d) 扣单状态更新为ordered（已下单）
--    e) 通知其他已响应的陪玩：扣单已下单
-- 
-- 6. 订单表字段完善：
--    a) 添加withhold_id字段，关联扣单ID
--    b) 如果订单来自扣单，记录关联关系
-- 
-- 7. 查询符合条件的陪玩逻辑：
--    a) 游戏ID匹配
--    b) 性别匹配（如果要求不为none）
--    c) 陪玩类型匹配（通过游戏认证表的type_id）
--    d) 价格范围匹配（游戏名片的价格在min_price和max_price之间）
--    e) 陪玩状态：启用且审核通过
--    f) 游戏名片状态：启用且信息完善
--    g) 价格审核状态：通过或无需审核
--    h) 在线状态：在线（可选，根据业务需求）
-- 
-- 8. GoEasy消息类型定义：
--    a) withhold: 扣单推送（用户->陪玩）
--    b) withhold_response: 扣单响应（陪玩->用户）
--    c) withhold_status_update: 扣单状态更新（系统->陪玩/用户）
--        - 状态: closed（已关闭）、ordered（已下单）

-- ============================================
-- 在陪玩订单表添加扣单ID字段
-- ============================================

ALTER TABLE `ba_site_accompany_order`
  ADD COLUMN `withhold_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '扣单ID(如果订单来自扣单)' AFTER `order_type`,
  ADD KEY `idx_withhold_id` (`withhold_id`);
