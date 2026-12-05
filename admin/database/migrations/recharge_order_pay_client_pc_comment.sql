-- 充值订单 pay_client 字段注释扩展为支持 pc
-- 表前缀非 ba_ 时请替换表名

ALTER TABLE `ba_site_user_recharge_order`
MODIFY COLUMN `pay_client` varchar(10) NOT NULL DEFAULT 'app' COMMENT '支付客户端:app=APP,h5=H5外链,pc=PC网页' AFTER `pay_type`;
