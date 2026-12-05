-- 为评价表添加是否匿名字段
SET @nowTime = UNIX_TIMESTAMP();

ALTER TABLE `ba_site_accompany_review`
    ADD COLUMN `is_anonymous` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '是否匿名:0=否,1=是' AFTER `images`;

