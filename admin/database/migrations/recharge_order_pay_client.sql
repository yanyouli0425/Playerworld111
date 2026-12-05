-- 充值订单增加支付客户端标识（表前缀非 ba_ 时请替换表名）
-- 若列已存在，执行本脚本会报错，可忽略或先检查 information_schema

ALTER TABLE `ba_site_user_recharge_order`
ADD COLUMN `pay_client` varchar(10) NOT NULL DEFAULT 'app' COMMENT '支付客户端:app=APP,h5=H5外链' AFTER `pay_type`;
