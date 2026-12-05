-- 用户标签系统测试数据
-- 表前缀：ba_site_
-- 注意：执行前请确保已执行 user_tag_tables.sql

SET @nowTime = UNIX_TIMESTAMP();
SET @userId = 1; -- 测试用户ID

-- ============================================
-- 1. 标签定义测试数据
-- ============================================
INSERT INTO `ba_site_user_tag` (`id`, `name`, `code`, `category`, `icon`, `color`, `description`, `status`, `sort`, `create_time`, `update_time`) VALUES
(1, '喜欢FPS游戏', 'fps_game_lover', '游戏偏好', 'el-icon-Aim', '#FF6B6B', '喜欢第一人称射击类游戏', 'enable', 100, @nowTime, @nowTime),
(2, '喜欢MOBA游戏', 'moba_game_lover', '游戏偏好', 'el-icon-Trophy', '#4ECDC4', '喜欢多人在线战术竞技类游戏', 'enable', 99, @nowTime, @nowTime),
(3, '喜欢逛论坛', 'forum_lover', '行为偏好', 'el-icon-ChatLineRound', '#95E1D3', '经常浏览和参与论坛讨论', 'enable', 98, @nowTime, @nowTime),
(4, '喜欢搜索', 'search_lover', '行为偏好', 'el-icon-Search', '#F38181', '经常使用搜索功能', 'enable', 97, @nowTime, @nowTime),
(5, '高消费用户', 'high_consumer', '消费偏好', 'el-icon-Money', '#FFD93D', '消费金额较高的用户', 'enable', 96, @nowTime, @nowTime),
(6, '喜欢女性陪玩', 'female_companion_prefer', '性别偏好', 'el-icon-Female', '#FF9FF3', '偏好选择女性陪玩', 'enable', 95, @nowTime, @nowTime),
(7, '喜欢男性陪玩', 'male_companion_prefer', '性别偏好', 'el-icon-Male', '#54A0FF', '偏好选择男性陪玩', 'enable', 94, @nowTime, @nowTime),
(8, 'PC端用户', 'pc_user', '行为偏好', 'el-icon-Monitor', '#5F27CD', '主要在PC端使用', 'enable', 93, @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- ============================================
-- 2. 行为类型定义测试数据
-- ============================================
INSERT INTO `ba_site_user_behavior_type` (`id`, `name`, `code`, `module`, `description`, `status`, `create_time`, `update_time`) VALUES
(1, '查看游戏详情', 'view_game_detail', '游戏', '用户查看游戏详情页面', 'enable', @nowTime, @nowTime),
(2, '搜索游戏', 'search_game', '搜索', '用户搜索游戏', 'enable', @nowTime, @nowTime),
(3, '搜索帖子', 'search_post', '搜索', '用户在论坛搜索帖子', 'enable', @nowTime, @nowTime),
(4, '浏览论坛', 'browse_forum', '论坛', '用户浏览论坛页面', 'enable', @nowTime, @nowTime),
(5, '下单陪玩', 'order_companion', '陪玩', '用户下单购买陪玩服务', 'enable', @nowTime, @nowTime),
(6, '查看陪玩详情', 'view_companion_detail', '陪玩', '用户查看陪玩详情页面', 'enable', @nowTime, @nowTime),
(7, '收藏游戏', 'collect_game', '游戏', '用户收藏游戏', 'enable', @nowTime, @nowTime),
(8, '发布帖子', 'publish_post', '论坛', '用户在论坛发布帖子', 'enable', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- ============================================
-- 3. 行为-标签映射配置测试数据
-- ============================================
-- 查看FPS游戏详情 -> 喜欢FPS游戏
INSERT INTO `ba_site_user_behavior_tag_mapping` (`id`, `behavior_type_id`, `tag_id`, `condition_type`, `condition_config`, `base_weight`, `weight_type`, `weight_formula`, `max_weight`, `priority`, `status`, `create_time`, `update_time`) VALUES
(1, 1, 1, 'game_type', '{"game_type":"FPS","platform":"PC"}', 5.00, 'fixed', NULL, 100.00, 100, 'enable', @nowTime, @nowTime),
-- 查看MOBA游戏详情 -> 喜欢MOBA游戏
(2, 1, 2, 'game_type', '{"game_type":"MOBA","platform":"PC"}', 5.00, 'fixed', NULL, 100.00, 100, 'enable', @nowTime, @nowTime),
-- 搜索游戏（无条件） -> 喜欢搜索
(3, 2, 4, 'none', NULL, 3.00, 'fixed', NULL, 100.00, 90, 'enable', @nowTime, @nowTime),
-- 搜索帖子（无条件） -> 喜欢搜索
(4, 3, 4, 'none', NULL, 3.00, 'fixed', NULL, 100.00, 90, 'enable', @nowTime, @nowTime),
-- 浏览论坛（无条件） -> 喜欢逛论坛
(5, 4, 3, 'none', NULL, 2.00, 'fixed', NULL, 100.00, 80, 'enable', @nowTime, @nowTime),
-- 下单陪玩（动态权重，根据价格计算） -> 高消费用户
(6, 5, 5, 'none', NULL, 1.00, 'dynamic', '{"type":"multiply","field":"price","factor":0.1}', 50.00, 100, 'enable', @nowTime, @nowTime),
-- 查看女性陪玩详情 -> 喜欢女性陪玩
(7, 6, 6, 'keyword', '{"keywords":["女","female"],"match_type":"contains","field":"gender"}', 3.00, 'fixed', NULL, 100.00, 95, 'enable', @nowTime, @nowTime),
-- 查看男性陪玩详情 -> 喜欢男性陪玩
(8, 6, 7, 'keyword', '{"keywords":["男","male"],"match_type":"contains","field":"gender"}', 3.00, 'fixed', NULL, 100.00, 95, 'enable', @nowTime, @nowTime),
-- PC端访问 -> PC端用户
(9, 1, 8, 'keyword', '{"keywords":["PC","pc","windows"],"match_type":"contains","field":"platform"}', 1.00, 'fixed', NULL, 100.00, 70, 'enable', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- ============================================
-- 4. 用户标签权重测试数据（user_id=1）
-- ============================================
INSERT INTO `ba_site_user_tag_weight` (`id`, `user_id`, `tag_id`, `weight`, `last_behavior_time`, `trigger_count`, `create_time`, `update_time`) VALUES
(1, @userId, 1, 25.50, @nowTime, 5, @nowTime, @nowTime),
(2, @userId, 2, 15.00, @nowTime - 86400, 3, @nowTime - 86400, @nowTime - 86400),
(3, @userId, 3, 18.00, @nowTime - 3600, 9, @nowTime - 7200, @nowTime - 3600),
(4, @userId, 4, 12.00, @nowTime - 1800, 4, @nowTime - 3600, @nowTime - 1800),
(5, @userId, 5, 35.20, @nowTime - 600, 2, @nowTime - 1200, @nowTime - 600),
(6, @userId, 6, 8.00, @nowTime - 300, 2, @nowTime - 600, @nowTime - 300),
(7, @userId, 8, 5.00, @nowTime - 60, 5, @nowTime - 300, @nowTime - 60)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- ============================================
-- 5. 用户行为日志测试数据（user_id=1）
-- ============================================
INSERT INTO `ba_site_user_behavior_log` (`id`, `user_id`, `behavior_type_id`, `behavior_data`, `tag_ids`, `weights`, `create_time`) VALUES
(1, @userId, 1, '{"game_type":"FPS","platform":"PC","game_name":"穿越火线"}', '[1,8]', '{"1":5,"8":1}', @nowTime - 3600),
(2, @userId, 1, '{"game_type":"FPS","platform":"PC","game_name":"CS:GO"}', '[1,8]', '{"1":5,"8":1}', @nowTime - 1800),
(3, @userId, 1, '{"game_type":"MOBA","platform":"PC","game_name":"英雄联盟"}', '[2,8]', '{"2":5,"8":1}', @nowTime - 900),
(4, @userId, 4, '{"forum_id":1,"forum_name":"游戏讨论区"}', '[3]', '{"3":2}', @nowTime - 600),
(5, @userId, 3, '{"keyword":"游戏攻略","search_type":"post"}', '[4]', '{"4":3}', @nowTime - 300),
(6, @userId, 5, '{"companion_id":10,"price":352,"gender":"女","service_type":"游戏陪玩"}', '[5,6]', '{"5":35.2,"6":3}', @nowTime - 60)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- ============================================
-- 6. 权重规则配置测试数据（可选）
-- ============================================
INSERT INTO `ba_site_user_tag_weight_rule` (`id`, `name`, `rule_type`, `rule_config`, `status`, `sort`, `create_time`, `update_time`) VALUES
(1, '时间衰减规则', 'time_decay', '{"type":"time_decay","decay_rate":0.95,"decay_interval":86400}', 'enable', 100, @nowTime, @nowTime),
(2, '上限控制规则', 'max_limit', '{"type":"max_limit","max_weight":1000,"min_weight":0}', 'enable', 90, @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- ============================================
-- 测试数据说明
-- ============================================
-- 1. 标签数据：8个标签，涵盖游戏偏好、行为偏好、消费偏好、性别偏好
-- 2. 行为类型：8个行为类型，涵盖游戏、搜索、论坛、陪玩模块
-- 3. 映射配置：9条映射规则，包含无条件、游戏类型、关键词等条件类型
-- 4. 用户标签权重：user_id=1的用户有7个标签的权重数据
-- 5. 行为日志：6条行为日志记录，展示不同行为的触发情况
-- 6. 权重规则：2条全局权重规则（时间衰减、上限控制）
