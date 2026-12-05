-- 阿里云号码认证（APP 一键登录 GetMobile）系统配置
-- 表前缀：若你的库不是 ba_，请全局替换 `ba_config` 为你的实际表名（如 li_config）

INSERT INTO `ba_config` (`name`, `group`, `title`, `tip`, `type`, `value`, `content`, `rule`, `extend`, `allow_del`, `weigh`)
SELECT 'aliyun_dypns_endpoint', 'aliyun_config', '阿里云号码认证 Endpoint', '默认dypnsapi.aliyuncs.com一般不改', 'string', 'dypnsapi.aliyuncs.com', NULL, '', '', 1, 56
WHERE NOT EXISTS (SELECT 1 FROM `ba_config` WHERE `name` = 'aliyun_dypns_endpoint');
