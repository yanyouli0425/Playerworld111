-- 为游戏名片表增加陪玩类型与等级字段
ALTER TABLE `ba_site_game_card`
  ADD COLUMN `type_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '陪玩类型ID(关联site_accompany_type)' AFTER `game_id`,
  ADD COLUMN `level_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '陪玩等级ID(关联game_accompany_level)' AFTER `type_id`,
  ADD KEY `type_id` (`type_id`),
  ADD KEY `level_id` (`level_id`);

