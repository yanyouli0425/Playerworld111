CREATE TABLE `ba_site_export_task` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT '0' COMMENT '用户ID/管理员ID',
  `type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '导出类型',
  `status` tinyint(1) DEFAULT '0' COMMENT '状态:0=待处理,1=处理中,2=已完成,3=失败',
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '文件路径/URL',
  `file_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '文件名',
  `file_size` int(11) DEFAULT '0' COMMENT '文件大小(字节)',
  `params` text COLLATE utf8mb4_unicode_ci COMMENT '导出参数(JSON)',
  `error_msg` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '错误信息',
  `create_time` int(11) DEFAULT '0' COMMENT '创建时间',
  `update_time` int(11) DEFAULT '0' COMMENT '更新时间',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='导出任务表';
