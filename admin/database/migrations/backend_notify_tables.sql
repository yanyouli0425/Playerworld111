-- 后台管理端订单/业务通知(替代 GoEasy 服务端推送)
CREATE TABLE IF NOT EXISTS `ba_site_backend_notify` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `receiver_type` varchar(20) NOT NULL DEFAULT '' COMMENT '接收方类型:platform=平台管理员,merchant=商家',
  `receiver_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT 'platform=ba_admin.id, merchant=俱乐部merchant_id',
  `scene` varchar(64) NOT NULL DEFAULT '' COMMENT '业务场景,与GoEasy payload.scene一致',
  `title` varchar(120) NOT NULL DEFAULT '' COMMENT '标题',
  `summary` varchar(500) NOT NULL DEFAULT '' COMMENT '摘要',
  `payload` text COMMENT 'JSON扩展:order_id,order_no,text等',
  `is_read` tinyint(1) unsigned NOT NULL DEFAULT '0' COMMENT '是否已读:0=否,1=是',
  `read_time` bigint(16) unsigned DEFAULT NULL COMMENT '阅读时间',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_receiver_read_time` (`receiver_type`,`receiver_id`,`is_read`,`create_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='后台订单/业务通知';
