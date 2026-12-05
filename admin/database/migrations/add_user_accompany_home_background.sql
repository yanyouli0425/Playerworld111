-- 用户表:陪玩主页背景图(与个人主页背景图区分,需资料审核)
ALTER TABLE `ba_user`
ADD COLUMN `accompany_home_background` varchar(255) NOT NULL DEFAULT '' COMMENT '陪玩主页背景图(文件URL,仅陪玩主页展示,需审核)' AFTER `background_image`;
