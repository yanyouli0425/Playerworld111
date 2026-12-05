INSERT INTO `ba_config` (`name`, `group`, `title`, `tip`, `type`, `value`, `content`, `rule`, `extend`, `weigh`) VALUES
('store_control_version_ios', 'app', '上架控制版本(iOS)', '用于上架控制的最低版本号(示例:1.0.0)', 'string', '1.0.0', '', '', '', 270),
('store_control_version_huawei', 'app', '上架控制版本(华为)', '用于上架控制的最低版本号(示例:1.0.0)', 'string', '1.0.0', '', '', '', 269),
('store_control_version_vivo', 'app', '上架控制版本(vivo)', '用于上架控制的最低版本号(示例:1.0.0)', 'string', '1.0.0', '', '', '', 268),
('store_control_version_oppo', 'app', '上架控制版本(OPPO)', '用于上架控制的最低版本号(示例:1.0.0)', 'string', '1.0.0', '', '', '', 267),
('store_control_version_xiaomi', 'app', '上架控制版本(小米)', '用于上架控制的最低版本号(示例:1.0.0)', 'string', '1.0.0', '', '', '', 266),
('store_control_version_sanxing', 'app', '上架控制版本(三星)', '用于上架控制的最低版本号(示例:1.0.0)', 'string', '1.0.0', '', '', '', 265),
('store_control_version_rongyao', 'app', '上架控制版本(荣耀)', '用于上架控制的最低版本号(示例:1.0.0)', 'string', '1.0.0', '', '', '', 264),
('app_update_version_ios', 'app', '程序更新版本(iOS)', '用于程序内更新检查的最新版本号(示例:1.0.1)', 'string', '', '', '', '', 240),
('app_update_version_huawei', 'app', '程序更新版本(华为)', '用于程序内更新检查的最新版本号(示例:1.0.1)', 'string', '', '', '', '', 239),
('app_update_version_vivo', 'app', '程序更新版本(vivo)', '用于程序内更新检查的最新版本号(示例:1.0.1)', 'string', '', '', '', '', 238),
('app_update_version_oppo', 'app', '程序更新版本(OPPO)', '用于程序内更新检查的最新版本号(示例:1.0.1)', 'string', '', '', '', '', 237),
('app_update_version_xiaomi', 'app', '程序更新版本(小米)', '用于程序内更新检查的最新版本号(示例:1.0.1)', 'string', '', '', '', '', 236),
('app_update_version_sanxing', 'app', '程序更新版本(三星)', '用于程序内更新检查的最新版本号(示例:1.0.1)', 'string', '', '', '', '', 235),
('app_update_version_rongyao', 'app', '程序更新版本(荣耀)', '用于程序内更新检查的最新版本号(示例:1.0.1)', 'string', '', '', '', '', 234),
('app_update_desc_ios', 'app', '程序更新描述(iOS)', '用于程序内更新提示文案', 'textarea', '', '', '', '', 220),
('app_update_desc_android', 'app', '程序更新描述(Android)', '用于程序内更新提示文案', 'textarea', '', '', '', '', 219)
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`), `tip` = VALUES(`tip`), `type` = VALUES(`type`), `value` = VALUES(`value`), `weigh` = VALUES(`weigh`);

