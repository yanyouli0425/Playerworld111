-- 官网信息表（单条记录维护，id 固定为 1）

CREATE TABLE IF NOT EXISTS `ba_site_official_info` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `company_name` varchar(120) NOT NULL DEFAULT '' COMMENT '公司名称',
  `company_address` varchar(255) NOT NULL DEFAULT '' COMMENT '公司地址',
  `after_sale_email` varchar(120) NOT NULL DEFAULT '' COMMENT '售后/服务邮箱',
  `recruit_email` varchar(120) NOT NULL DEFAULT '' COMMENT '招聘/考核邮箱',
  `cooperate_email` varchar(120) NOT NULL DEFAULT '' COMMENT '招商/合作邮箱',
  `record_number` varchar(80) NOT NULL DEFAULT '' COMMENT '备案号',
  `status` enum('enable','disable') NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='官网信息表';

INSERT INTO `ba_site_official_info` (`id`, `company_name`, `company_address`, `after_sale_email`, `recruit_email`, `cooperate_email`, `record_number`, `status`, `create_time`, `update_time`) VALUES
(1, '', '', '', '', '', '', 'enable', UNIX_TIMESTAMP(), UNIX_TIMESTAMP())
ON DUPLICATE KEY UPDATE `id`=`id`;
