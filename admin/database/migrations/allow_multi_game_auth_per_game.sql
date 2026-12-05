-- 允许同一个陪玩在同一游戏下提交多次游戏认证
-- 将原来的唯一索引改为普通联合索引
ALTER TABLE `ba_site_game_auth`
    DROP INDEX `accompany_game`,
    ADD INDEX `idx_accompany_game` (`accompany_id`, `game_id`);

