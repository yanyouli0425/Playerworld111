-- 多陪玩快速下单：陪玩订单参与陪玩拆账表、主订单增列、群聊成员表
-- 上线顺序：
--   1) 执行本 SQL（含 3 个 DDL 语句：新建 participants、ALTER 主订单、新建 chat_member）
--   2) 部署本次 PHP 代码改动
--   3) 已有的 order:autoCancel 定时任务已合并新增「多陪玩 participants 自动拒单」扫描，无需新增 crontab
--   4) 通知 C 端约定：placeOrder 支持 game_card_ids、详情新增 participants/chat_group_id、群聊 fan-out 协议
--   5) 后台管理端语言包/页面发布
SET @nowTime = UNIX_TIMESTAMP();

-- 1. 陪玩订单参与陪玩(多陪玩拆账)
CREATE TABLE IF NOT EXISTS `ba_accompany_order_participant` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `order_id` INT UNSIGNED NOT NULL COMMENT '主订单ID',
  `accompany_id` INT UNSIGNED NOT NULL COMMENT '陪玩ID',
  `accompany_user_id` INT UNSIGNED NOT NULL COMMENT '陪玩用户ID',
  `merchant_id` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '商家(俱乐部)ID,0表示个人陪玩',
  `game_card_id` INT UNSIGNED NOT NULL COMMENT '游戏名片ID',
  `unit_price` DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT '该陪玩单价(钻石)',
  `duration` DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT '服务时长/局数',
  `total_amount` DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT '该陪玩名下原价(钻石)',
  `coupon_share` DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT '分摊到该陪玩的优惠券抵扣(钻石)',
  `pay_amount` DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT '该陪玩实付(钻石)=total_amount-coupon_share',
  `platform_commission` DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT '平台抽成(钻石)',
  `club_commission` DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT '俱乐部抽成(钻石)',
  `accompany_income` DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT '该陪玩到手收益(钻石)',
  `status` VARCHAR(20) NOT NULL DEFAULT 'pending' COMMENT '参与状态:待接单=pending,已接单=accepted,服务中=playing,已完成=finished,已拒单=declined,已退款=refunded',
  `decline_reason` VARCHAR(255) NOT NULL DEFAULT '' COMMENT '拒单原因',
  `accept_time` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '接单时间',
  `decline_time` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '拒单时间',
  `finish_time` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '完成时间',
  `refund_time` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '退款时间',
  `refund_amount` DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT '已退金额(钻石)',
  `create_time` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '创建时间',
  `update_time` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_order_accompany` (`order_id`,`accompany_user_id`),
  KEY `idx_accompany_user_status` (`accompany_user_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='陪玩订单参与陪玩(多陪玩拆账)';

-- 2. 主订单表新增多陪玩支持字段
ALTER TABLE `ba_site_accompany_order`
  ADD COLUMN `is_multi_accompany` TINYINT NOT NULL DEFAULT 0 COMMENT '是否多陪玩订单:否=0,是=1' AFTER `merchant_income`,
  ADD COLUMN `chat_group_id` VARCHAR(64) NOT NULL DEFAULT '' COMMENT '订单群聊ID,多陪玩订单专用' AFTER `is_multi_accompany`,
  ADD COLUMN `refund_total` DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT '累计拒单/超时已退金额(钻石)' AFTER `chat_group_id`;

-- 3. 陪玩订单群聊成员快照
CREATE TABLE IF NOT EXISTS `ba_accompany_order_chat_member` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `order_id` INT UNSIGNED NOT NULL COMMENT '主订单ID',
  `group_id` VARCHAR(64) NOT NULL COMMENT '群聊ID(与主订单chat_group_id一致)',
  `goeasy_id` VARCHAR(64) NOT NULL COMMENT '成员GoEasy用户ID',
  `role` VARCHAR(20) NOT NULL DEFAULT 'accompany' COMMENT '成员角色:下单用户=buyer,陪玩=accompany',
  `status` VARCHAR(20) NOT NULL DEFAULT 'active' COMMENT '成员状态:活跃=active,已移除=removed',
  `removed_time` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '移除时间',
  `create_time` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '加入时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_group_goeasy` (`group_id`,`goeasy_id`),
  KEY `idx_order_id` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='陪玩订单群聊成员';
