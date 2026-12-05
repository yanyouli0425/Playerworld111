-- ============================================
-- App Store Server Notifications V2：通知日志表（可选）
-- ============================================

CREATE TABLE IF NOT EXISTS `ba_site_apple_asn_log` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `notification_uuid` varchar(64) NOT NULL DEFAULT '' COMMENT '通知UUID(notificationUUID)',
  `notification_type` varchar(64) NOT NULL DEFAULT '' COMMENT '通知类型(notificationType)',
  `subtype` varchar(64) NOT NULL DEFAULT '' COMMENT '子类型(subtype)',
  `environment` varchar(32) NOT NULL DEFAULT '' COMMENT '环境(Sandbox/Production)',
  `bundle_id` varchar(255) NOT NULL DEFAULT '' COMMENT 'Bundle ID',
  `transaction_id` varchar(64) NOT NULL DEFAULT '' COMMENT 'transactionId',
  `original_transaction_id` varchar(64) NOT NULL DEFAULT '' COMMENT 'originalTransactionId',
  `signed_payload` mediumtext NULL COMMENT 'Apple signedPayload(JWS)',
  `payload_json` mediumtext NULL COMMENT '解码后的 payload(JSON)',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_notification_uuid` (`notification_uuid`),
  KEY `notification_type` (`notification_type`),
  KEY `transaction_id` (`transaction_id`),
  KEY `create_time` (`create_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='苹果ASN V2通知日志表';

