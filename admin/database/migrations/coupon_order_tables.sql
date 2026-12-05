-- 优惠券管理和陪玩订单相关数据表

-- 优惠券表(基础优惠券信息)
CREATE TABLE IF NOT EXISTS `ba_site_coupon` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `name` varchar(100) NOT NULL DEFAULT '' COMMENT '优惠券名称',
  `type` varchar(30) NOT NULL DEFAULT 'full_reduce' COMMENT '参与条件类型:full_reduce=满减,no_threshold=无门槛',
  `condition_amount` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '满减金额(满多少元可用,type=full_reduce时有效)',
  `deduct_amount` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '面值',
  `valid_start_time` bigint(16) unsigned DEFAULT NULL COMMENT '有效期开始时间',
  `valid_end_time` bigint(16) unsigned DEFAULT NULL COMMENT '有效期结束时间',
  `validity_mode` varchar(30) NOT NULL DEFAULT 'fixed_range' COMMENT '有效期模式:fixed_range=固定时间,natural_day=自然日',
  `valid_natural_days` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '自然日有效天数(>0时生效，按领取日计算到第N天23:59:59)',
  `remark` varchar(255) NOT NULL DEFAULT '' COMMENT '使用说明',
  `weigh` int(10) NOT NULL DEFAULT '0' COMMENT '权重',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `type` (`type`),
  KEY `weigh` (`weigh`),
  KEY `valid_start_time` (`valid_start_time`),
  KEY `valid_end_time` (`valid_end_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='优惠券表';

-- 优惠券活动表(领取条件)
CREATE TABLE IF NOT EXISTS `ba_site_coupon_activity` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT '活动ID',
  `title` varchar(100) NOT NULL DEFAULT '' COMMENT '活动标题',
  `type` varchar(30) NOT NULL DEFAULT 'order_amount' COMMENT '活动类型:order_amount=下单金额,invite_count=带新数量,new_user=新用户注册奖励,register_time=老用户注册时间满,time_limit=限时领取,cdk=CDK兑换,vip_monthly=固定VIP按月发券,vip_buy_today=当天购买VIP发券,all_user_once=全员发放一次,fixed_vip_once=固定VIP直发一次',
  `limit_number` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '数值条件(下单金额/带新数量/注册天数等)',
  `limit_str` varchar(255) NOT NULL DEFAULT '' COMMENT '字符串条件(CDK兑换码等)',
  `target_vip_ids` varchar(500) NOT NULL DEFAULT '' COMMENT '目标VIP卡ID列表(逗号分隔)',
  `monthly_issue_enabled` tinyint(1) unsigned NOT NULL DEFAULT '0' COMMENT '是否开启按购买日期每月发券',
  `once_dispatched` tinyint(1) unsigned NOT NULL DEFAULT '0' COMMENT '一次性活动是否已发放',
  `last_dispatch_time` bigint(16) unsigned NOT NULL DEFAULT '0' COMMENT '最近发放时间',
  `start_time` bigint(16) unsigned DEFAULT NULL COMMENT '活动开始时间',
  `end_time` bigint(16) unsigned DEFAULT NULL COMMENT '活动结束时间',
  `is_show` tinyint(1) unsigned NOT NULL DEFAULT '1' COMMENT '用户是否可见:0=不可见,1=可见',
  `status` varchar(30) NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `weigh` int(10) NOT NULL DEFAULT '0' COMMENT '权重',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `type` (`type`),
  KEY `status` (`status`),
  KEY `is_show` (`is_show`),
  KEY `weigh` (`weigh`),
  KEY `start_time` (`start_time`),
  KEY `end_time` (`end_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='优惠券活动表';

-- 活动与优惠券关联表
CREATE TABLE IF NOT EXISTS `ba_site_coupon_activity_detail` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT '关联ID',
  `activity_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '活动ID',
  `coupon_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '优惠券ID',
  `quantity` int(10) unsigned NOT NULL DEFAULT '1' COMMENT '优惠券数量(每个用户可领取的数量)',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `activity_id` (`activity_id`),
  KEY `coupon_id` (`coupon_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='活动与优惠券关联表';

-- 活动参与记录表
CREATE TABLE IF NOT EXISTS `ba_site_coupon_activity_log` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT '记录ID',
  `user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '用户ID',
  `activity_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '活动ID',
  `issue_time` bigint(16) unsigned DEFAULT NULL COMMENT '领取时间',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `activity_id` (`activity_id`),
  KEY `issue_time` (`issue_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='活动参与记录表';

-- 用户优惠券表(用户领取的优惠券,冗余存储优惠券信息便于查询)
CREATE TABLE IF NOT EXISTS `ba_site_user_coupon` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '用户ID',
  `activity_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '活动ID',
  `coupon_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '优惠券ID',
  `coupon_name` varchar(100) NOT NULL DEFAULT '' COMMENT '优惠券名称',
  `coupon_code` varchar(100) NOT NULL DEFAULT '' COMMENT '优惠券唯一标识',
  `type` varchar(30) NOT NULL DEFAULT 'full_reduce' COMMENT '优惠券类型:full_reduce=满减,no_threshold=无门槛',
  `condition_amount` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '最低消费金额',
  `deduct_amount` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '优惠券面值',
  `obtain_time` bigint(16) unsigned DEFAULT NULL COMMENT '领取时间',
  `valid_start_time` bigint(16) unsigned NOT NULL DEFAULT '0' COMMENT '生效开始时间(0表示按领取时间生效)',
  `expire_time` bigint(16) unsigned DEFAULT NULL COMMENT '实际过期时间',
  `issue_source` varchar(30) NOT NULL DEFAULT 'activity' COMMENT '发放来源:activity,vip_pay,manual,cron',
  `issue_key` varchar(100) NOT NULL DEFAULT '' COMMENT '发放幂等键(活动ID+用户ID+周期键)',
  `use_status` varchar(30) NOT NULL DEFAULT 'unused' COMMENT '使用状态:unused=未使用,used=已使用,expired=已过期',
  `use_time` bigint(16) unsigned DEFAULT NULL COMMENT '使用时间',
  `order_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '使用订单ID',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `coupon_code` (`coupon_code`),
  KEY `user_id` (`user_id`),
  KEY `activity_id` (`activity_id`),
  KEY `coupon_id` (`coupon_id`),
  KEY `use_status` (`use_status`),
  KEY `valid_start_time` (`valid_start_time`),
  KEY `expire_time` (`expire_time`),
  KEY `issue_source` (`issue_source`),
  KEY `issue_key` (`issue_key`),
  KEY `order_id` (`order_id`),
  KEY `obtain_time` (`obtain_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户优惠券表';

-- 陪玩订单表
CREATE TABLE IF NOT EXISTS `ba_site_accompany_order` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `order_no` varchar(50) NOT NULL DEFAULT '' COMMENT '订单号',
  `user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '用户ID(下单用户)',
  `accompany_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '陪玩ID',
  `accompany_user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '陪玩用户ID(便于关联显示昵称)',
  `game_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '游戏ID',
  `game_card_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '游戏名片ID',
  `unit_price` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '单价(每小时或每局的价格)',
  `price_unit` varchar(30) NOT NULL DEFAULT 'hour' COMMENT '价格单位:hour=小时,round=局数',
  `duration` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '时长(小时数或局数)',
  `total_amount` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '订单总金额',
  `coupon_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '使用的优惠券ID(0表示未使用)',
  `coupon_amount` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '优惠券减免金额',
  `pay_amount` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '实付金额',
  `pay_type` varchar(30) NOT NULL DEFAULT '' COMMENT '支付方式:wechat=微信,alipay=支付宝,balance=余额',
  `pay_status` varchar(30) NOT NULL DEFAULT 'unpaid' COMMENT '支付状态:unpaid=未支付,paid=已支付,cancelled=已取消,refunded=已退款',
  `pay_time` bigint(16) unsigned DEFAULT NULL COMMENT '支付时间',
  `customer_requirement` text COMMENT '客户其它要求',
  `order_status` varchar(30) NOT NULL DEFAULT 'pending' COMMENT '订单状态:pending=待接单,accepted=已接单,playing=游戏中,completed=已完成,cancelled=已取消,refunded=已退款',
  `accept_time` bigint(16) unsigned DEFAULT NULL COMMENT '接单时间',
  `start_time` bigint(16) unsigned DEFAULT NULL COMMENT '开始时间',
  `end_time` bigint(16) unsigned DEFAULT NULL COMMENT '结束时间',
  `complete_time` bigint(16) unsigned DEFAULT NULL COMMENT '完成时间',
  `cancel_time` bigint(16) unsigned DEFAULT NULL COMMENT '取消时间',
  `cancel_reason` varchar(255) NOT NULL DEFAULT '' COMMENT '取消原因',
  `refund_time` bigint(16) unsigned DEFAULT NULL COMMENT '退款时间',
  `refund_reason` varchar(255) NOT NULL DEFAULT '' COMMENT '退款原因',
  `remark` varchar(255) NOT NULL DEFAULT '' COMMENT '备注',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `order_no` (`order_no`),
  KEY `user_id` (`user_id`),
  KEY `accompany_id` (`accompany_id`),
  KEY `accompany_user_id` (`accompany_user_id`),
  KEY `game_id` (`game_id`),
  KEY `game_card_id` (`game_card_id`),
  KEY `coupon_id` (`coupon_id`),
  KEY `pay_status` (`pay_status`),
  KEY `order_status` (`order_status`),
  KEY `pay_type` (`pay_type`),
  KEY `create_time` (`create_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='陪玩订单表';
