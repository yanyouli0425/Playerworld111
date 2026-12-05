-- 游戏认证表和游戏名片表新增用户ID字段

-- 游戏认证表添加用户ID字段
ALTER TABLE `ba_site_game_auth` ADD COLUMN `user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '用户ID' AFTER `accompany_id`;
ALTER TABLE `ba_site_game_auth` ADD INDEX `user_id` (`user_id`);

-- 游戏名片表添加用户ID字段
ALTER TABLE `ba_site_game_card` ADD COLUMN `user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '用户ID' AFTER `accompany_id`;
ALTER TABLE `ba_site_game_card` ADD INDEX `user_id` (`user_id`);

-- 更新现有数据：从陪玩表获取用户ID
UPDATE `ba_site_game_auth` ga 
INNER JOIN `ba_site_accompany` a ON ga.accompany_id = a.id 
SET ga.user_id = a.user_id 
WHERE ga.user_id = 0;

UPDATE `ba_site_game_card` gc 
INNER JOIN `ba_site_accompany` a ON gc.accompany_id = a.id 
SET gc.user_id = a.user_id 
WHERE gc.user_id = 0;
