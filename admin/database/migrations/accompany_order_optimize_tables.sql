-- ============================================
-- 陪玩订单优化相关数据表
-- 创建时间: 2026-01-29
-- ============================================

-- 订单完单截图表
CREATE TABLE IF NOT EXISTS `ba_site_accompany_order_screenshot` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `order_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '订单ID',
  `screenshot_url` varchar(255) NOT NULL DEFAULT '' COMMENT '截图URL',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_order_id` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='订单完单截图表';

-- 提前结束订单申请表
CREATE TABLE IF NOT EXISTS `ba_site_accompany_order_early_end` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `order_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '订单ID',
  `applicant_type` varchar(30) NOT NULL DEFAULT '' COMMENT '申请人类型:user=用户,accompany=陪玩',
  `applicant_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '申请人ID(用户ID或陪玩ID)',
  `reason` varchar(255) NOT NULL DEFAULT '' COMMENT '申请结束原因',
  `refund_amount` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '申退金额(元)',
  `status` varchar(30) NOT NULL DEFAULT 'pending' COMMENT '状态:pending=待同意,agreed=已同意,rejected=已拒绝,cancelled=已取消',
  `agree_user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '同意人ID(对方用户ID)',
  `agree_time` bigint(16) unsigned DEFAULT NULL COMMENT '同意时间',
  `reject_reason` varchar(255) NOT NULL DEFAULT '' COMMENT '拒绝原因',
  `reject_time` bigint(16) unsigned DEFAULT NULL COMMENT '拒绝时间',
  `cancel_time` bigint(16) unsigned DEFAULT NULL COMMENT '取消时间',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_order_id` (`order_id`),
  KEY `idx_applicant` (`applicant_type`,`applicant_id`),
  KEY `idx_status` (`status`),
  KEY `idx_create_time` (`create_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='提前结束订单申请表';

-- 售后订单表
CREATE TABLE IF NOT EXISTS `ba_site_accompany_order_after_sale` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `order_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '订单ID',
  `applicant_type` varchar(30) NOT NULL DEFAULT '' COMMENT '申请人类型:user=用户,accompany=陪玩',
  `applicant_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '申请人ID(用户ID或陪玩用户ID)',
  `reason` varchar(255) NOT NULL DEFAULT '' COMMENT '申请原因',
  `description` text COMMENT '补充说明',
  `pay_amount` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '订单实付金额(元)',
  `service_deduct_amount` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '服务扣除金额(元)',
  `refund_amount` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '退回金额(元)',
  `status` varchar(30) NOT NULL DEFAULT 'processing' COMMENT '状态:processing=处理中,processed=已处理,cancelled=已取消',
  `process_remark` varchar(255) NOT NULL DEFAULT '' COMMENT '处理备注',
  `process_time` bigint(16) unsigned DEFAULT NULL COMMENT '处理时间',
  `cancel_time` bigint(16) unsigned DEFAULT NULL COMMENT '取消时间',
  `is_deleted` tinyint(1) unsigned NOT NULL DEFAULT '0' COMMENT '是否已删除:0=否,1=是',
  `delete_time` bigint(16) unsigned DEFAULT NULL COMMENT '删除时间',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_order_id` (`order_id`),
  KEY `idx_applicant` (`applicant_type`,`applicant_id`),
  KEY `idx_status` (`status`),
  KEY `idx_is_deleted` (`is_deleted`),
  KEY `idx_create_time` (`create_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='售后订单表';

-- 售后订单图片表
CREATE TABLE IF NOT EXISTS `ba_site_accompany_order_after_sale_image` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `after_sale_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '售后订单ID',
  `image_url` varchar(255) NOT NULL DEFAULT '' COMMENT '图片URL',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_after_sale_id` (`after_sale_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='售后订单图片表';

-- ============================================
-- 修改订单表状态字段说明
-- ============================================

-- 订单状态说明更新：
-- pending=待接单
-- accepted=待服务（原：已接单）
-- playing=服务中（原：游戏中）
-- completed=已完成
-- cancelled=已取消（取消后自动退款，不再有refunded状态）
-- 
-- 注意：原refunded（已退款）状态已移除，取消订单后自动退款

-- ============================================
-- 业务逻辑说明
-- ============================================
-- 
-- 1. 订单状态优化：
--    a) 已接单(accepted) -> 待服务：陪玩接单后，订单进入待服务状态
--    b) 游戏中(playing) -> 服务中：开始服务后，订单进入服务中状态
--    c) 移除已退款(refunded)状态：取消订单后自动退款，不再单独标记退款状态
-- 
-- 2. 完单截图功能：
--    a) 陪玩结束订单时，可以上传最多4张完单截图
--    b) 截图存储在 ba_site_accompany_order_screenshot 表
--    c) 每张截图有排序字段（0-3），用于前端展示顺序
-- 
-- 3. 提前结束订单功能：
--    a) 陪玩或用户都可以申请提前结束订单
--    b) 申请时需要填写：申请结束原因、申退金额
--    c) 需要对方（陪玩或用户）同意才能生效
--    d) 同意后，系统自动退款部分金额，订单状态变为已完成
--    e) 如果对方拒绝，需要填写拒绝原因
--    f) 申请人可以取消申请
--    g) 一个订单只能有一个有效的提前结束申请（通过UNIQUE KEY保证）
-- 
-- 4. 售后订单功能：
--    a) 用户或陪玩可以申请售后
--    b) 申请时需要填写：申请原因、补充说明、上传图片（最多3张）
--    c) 需要填写：订单实付金额、服务扣除金额、退回金额
--    d) 状态流转：
--       - processing（处理中）：可以取消投诉
--       - processed（已处理）：管理员处理完成
--       - cancelled（已取消）：申请人主动取消
--    e) 可以删除订单（软删除，is_deleted=1）
--    f) 一个订单只能有一个有效的售后申请（通过UNIQUE KEY保证）
-- 
-- 5. 数据关联：
--    a) 订单完单截图表：通过 order_id 关联订单
--    b) 提前结束申请表：通过 order_id 关联订单，UNIQUE KEY确保一个订单只有一个申请
--    c) 售后订单表：通过 order_id 关联订单，UNIQUE KEY确保一个订单只有一个售后申请
--    d) 售后订单图片表：通过 after_sale_id 关联售后订单
-- 
-- 6. 状态流转示例：
--    a) 正常流程：pending(待接单) -> accepted(待服务) -> playing(服务中) -> completed(已完成)
--    b) 提前结束：pending(待接单) -> accepted(待服务) -> [申请提前结束] -> [对方同意] -> completed(已完成)
--    c) 取消订单：pending(待接单) -> cancelled(已取消) -> [自动退款]
--    d) 售后流程：completed(已完成) -> [申请售后] -> processing(处理中) -> processed(已处理) 或 cancelled(已取消)
