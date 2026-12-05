-- 为订单表添加双方删除标记字段（仅影响各自视图）
SET @nowTime = UNIX_TIMESTAMP();

ALTER TABLE `ba_site_accompany_order`
    ADD COLUMN `is_deleted_by_user` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '用户侧是否删除:0=否,1=是' AFTER `remark`,
    ADD COLUMN `is_deleted_by_accompany` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '陪玩侧是否删除:0=否,1=是' AFTER `is_deleted_by_user`;

