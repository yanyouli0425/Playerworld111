ALTER TABLE `ba_user` ADD COLUMN `inviter_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '邀请人ID' AFTER `mobile`;
