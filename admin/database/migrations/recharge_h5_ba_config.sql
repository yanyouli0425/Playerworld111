-- H5 外链充值相关系统配置（ba_config，group=recharge_h5）
-- 表前缀非 ba_ 时请替换 `ba_config`

INSERT INTO `ba_config` (`name`, `group`, `title`, `tip`, `type`, `value`, `content`, `rule`, `extend`, `weigh`)
SELECT 'recharge_h5_jump_url', 'recharge_h5', 'H5 收银台跳转链接', 'App WebView 应打开的完整 HTTPS 地址（H5 充值落地页）', 'string', '', '', '', '', 100
WHERE NOT EXISTS (SELECT 1 FROM `ba_config` WHERE `name` = 'recharge_h5_jump_url');

INSERT INTO `ba_config` (`name`, `group`, `title`, `tip`, `type`, `value`, `content`, `rule`, `extend`, `weigh`)
SELECT 'recharge_h5_wap_url', 'recharge_h5', '微信 H5 wap_url', 'scene_info.h5_info.wap_url，须 https 且与微信商户平台报备一致', 'string', '', '', '', '', 99
WHERE NOT EXISTS (SELECT 1 FROM `ba_config` WHERE `name` = 'recharge_h5_wap_url');

INSERT INTO `ba_config` (`name`, `group`, `title`, `tip`, `type`, `value`, `content`, `rule`, `extend`, `weigh`)
SELECT 'recharge_h5_wap_name', 'recharge_h5', '微信 H5 wap_name', 'scene_info.h5_info.wap_name，如「在线充值」', 'string', '在线充值', '', '', '', 98
WHERE NOT EXISTS (SELECT 1 FROM `ba_config` WHERE `name` = 'recharge_h5_wap_name');

INSERT INTO `ba_config` (`name`, `group`, `title`, `tip`, `type`, `value`, `content`, `rule`, `extend`, `weigh`)
SELECT 'recharge_h5_alipay_return_url', 'recharge_h5', '支付宝手机网站 return_url', '支付完成后同步回跳页（HTTPS）', 'string', '', '', '', '', 97
WHERE NOT EXISTS (SELECT 1 FROM `ba_config` WHERE `name` = 'recharge_h5_alipay_return_url');

INSERT INTO `ba_config` (`name`, `group`, `title`, `tip`, `type`, `value`, `content`, `rule`, `extend`, `weigh`)
SELECT 'recharge_h5_alipay_quit_url', 'recharge_h5', '支付宝手机网站 quit_url', '用户中途退出支付时的跳转页（HTTPS），可与 return 相同', 'string', '', '', '', '', 96
WHERE NOT EXISTS (SELECT 1 FROM `ba_config` WHERE `name` = 'recharge_h5_alipay_quit_url');
