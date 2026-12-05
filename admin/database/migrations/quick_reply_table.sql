-- 快捷回复表结构
-- 说明：平台与商家共用一张表，通过 owner_type + owner_id 区分
-- 平台快捷回复：owner_type='platform' AND owner_id=0
-- 商家快捷回复：owner_type='merchant' AND owner_id=商家ID

CREATE TABLE IF NOT EXISTS `ba_site_quick_reply` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `owner_type` enum('platform','merchant') NOT NULL DEFAULT 'platform' COMMENT '所属类型:platform=平台,merchant=商家',
  `owner_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '所属ID:0=平台,>0=商家ID',
  `scene` varchar(50) NOT NULL DEFAULT '' COMMENT '使用场景:customer_service=客服',
  `content` text NOT NULL COMMENT '快捷回复内容',
  `status` enum('enable','disable') NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `weigh` int(10) NOT NULL DEFAULT '0' COMMENT '权重(排序,越大越前)',
  `create_time` int(10) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` int(10) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_owner` (`owner_type`,`owner_id`),
  KEY `idx_scene` (`scene`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='快捷回复表';

