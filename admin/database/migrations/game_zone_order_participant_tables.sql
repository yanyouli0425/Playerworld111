-- 玩法专区订单参与陪玩分成表
SET @nowTime = UNIX_TIMESTAMP();

CREATE TABLE IF NOT EXISTS `ba_game_zone_order_participant` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL COMMENT '订单ID',
  `accompany_user_id` INT UNSIGNED NOT NULL COMMENT '参与陪玩用户ID',
  `ratio` DECIMAL(5,2) NOT NULL DEFAULT 0.00 COMMENT '分成比例(百分比,总和=100)',
  `create_time` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_order_id` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='玩法专区订单参与陪玩分成';

