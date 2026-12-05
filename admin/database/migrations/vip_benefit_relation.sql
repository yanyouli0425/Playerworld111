-- VIP 与权益多对多中间表（若不存在则执行）
CREATE TABLE IF NOT EXISTS `ba_site_vip_benefit_relation` (
  `vip_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT 'VIP ID',
  `benefit_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '权益ID',
  PRIMARY KEY (`vip_id`,`benefit_id`),
  KEY `benefit_id` (`benefit_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='VIP与权益关联表';

-- VIP会员管理：查看某套餐下会员列表（按钮权限，与前端 vip/index/members 对应）
SET @nowTime = UNIX_TIMESTAMP();
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2614, 2601, 'button', '会员列表', 'vip/index/members', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

