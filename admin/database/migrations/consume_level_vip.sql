-- 用户消费等级与永久 VIP 改造
-- 说明：项目默认表前缀为 ba_，如部署环境前缀不同，请按实际前缀调整。

CREATE TABLE IF NOT EXISTS `ba_site_consume_level` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `name` varchar(50) NOT NULL DEFAULT '' COMMENT '等级名称',
  `min_consumed_diamonds` bigint(20) unsigned NOT NULL DEFAULT '0' COMMENT '累计消费钻石门槛（实际钻石数，不乘100）',
  `status` varchar(30) NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `weigh` int(10) NOT NULL DEFAULT '0' COMMENT '权重(排序)',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `min_consumed_diamonds` (`min_consumed_diamonds`),
  KEY `status` (`status`),
  KEY `weigh` (`weigh`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户消费等级表';

ALTER TABLE `ba_user`
  ADD COLUMN `consume_level_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '当前消费等级ID' AFTER `money`,
  ADD COLUMN `cumulative_consumed_diamonds` bigint(20) unsigned NOT NULL DEFAULT '0' COMMENT '累计消费钻石（实际钻石数，不乘100）' AFTER `consume_level_id`,
  ADD KEY `consume_level_id` (`consume_level_id`),
  ADD KEY `cumulative_consumed_diamonds` (`cumulative_consumed_diamonds`);

ALTER TABLE `ba_site_vip`
  ADD COLUMN `consume_level_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '成为该VIP所需消费等级ID' AFTER `duration`,
  ADD KEY `consume_level_id` (`consume_level_id`);

-- 历史消费回填：UserMoneyLog.money 底层按 *100 存储，这里写入实际钻石数。
UPDATE `ba_user` u
LEFT JOIN (
  SELECT `user_id`, FLOOR(SUM(ABS(`money`)) / 100) AS `consumed`
  FROM `ba_user_money_log`
  WHERE `money` < 0 AND IFNULL(`is_rollback`, 0) = 0
  GROUP BY `user_id`
) t ON t.`user_id` = u.`id`
SET u.`cumulative_consumed_diamonds` = IFNULL(t.`consumed`, 0);

SET @nowTime = UNIX_TIMESTAMP();

INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2790, 2600, 'menu', '消费等级管理', 'consume/level', 'consume/level', 'el-icon-Medal', 'tab', '/src/views/backend/consume/level/index.vue', 1, 96, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2791, 2790, 'button', '查看', 'consume/level/index', @nowTime, @nowTime),
(2792, 2790, 'button', '添加', 'consume/level/add', @nowTime, @nowTime),
(2793, 2790, 'button', '编辑', 'consume/level/edit', @nowTime, @nowTime),
(2794, 2790, 'button', '删除', 'consume/level/del', @nowTime, @nowTime),
(2795, 2790, 'button', '快速排序', 'consume/level/sortable', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;
