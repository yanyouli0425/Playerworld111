-- 积分商城多规格商品数据表
-- 表前缀: ba_site_

-- 快递公司表
CREATE TABLE IF NOT EXISTS `ba_site_express_company` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `name` varchar(50) NOT NULL DEFAULT '' COMMENT '快递公司名称',
  `code` varchar(50) NOT NULL DEFAULT '' COMMENT '快递公司代码',
  `status` varchar(30) NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `weigh` int(10) NOT NULL DEFAULT '0' COMMENT '权重',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`),
  KEY `status` (`status`),
  KEY `weigh` (`weigh`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='快递公司表';

-- 商品分类表
CREATE TABLE IF NOT EXISTS `ba_site_score_goods_category` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `name` varchar(50) NOT NULL DEFAULT '' COMMENT '分类名称',
  `status` varchar(30) NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `weigh` int(10) NOT NULL DEFAULT '0' COMMENT '权重',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `status` (`status`),
  KEY `weigh` (`weigh`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='积分商城商品分类表';

-- 商品表
CREATE TABLE IF NOT EXISTS `ba_site_score_goods` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `category_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '分类ID',
  `name` varchar(100) NOT NULL DEFAULT '' COMMENT '商品名称',
  `image` varchar(255) NOT NULL DEFAULT '' COMMENT '商品主图',
  `images` text COMMENT '商品图片(JSON数组)',
  `description` text COMMENT '商品描述',
  `price` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '基础价格',
  `freight` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '运费(元,实际金额,0元表示免运费)',
  `stock` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '总库存',
  `sales` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '销量',
  `status` varchar(30) NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `weigh` int(10) NOT NULL DEFAULT '0' COMMENT '权重',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `category_id` (`category_id`),
  KEY `status` (`status`),
  KEY `weigh` (`weigh`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='积分商城商品表';

-- 商品规格属性表(如:颜色、尺寸)
CREATE TABLE IF NOT EXISTS `ba_site_score_goods_spec` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `goods_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '商品ID',
  `name` varchar(50) NOT NULL DEFAULT '' COMMENT '规格名称(如:颜色、尺寸)',
  `label` varchar(50) NOT NULL DEFAULT '' COMMENT '规格标签(前端显示用,如:颜色、尺寸)',
  `weigh` int(10) NOT NULL DEFAULT '0' COMMENT '权重',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `goods_id` (`goods_id`),
  KEY `weigh` (`weigh`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='商品规格属性表';

-- 商品规格值表(如:红色、蓝色、S、M)
CREATE TABLE IF NOT EXISTS `ba_site_score_goods_spec_value` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `spec_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '规格属性ID',
  `name` varchar(50) NOT NULL DEFAULT '' COMMENT '规格值名称(如:红色、S)',
  `weigh` int(10) NOT NULL DEFAULT '0' COMMENT '权重',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `spec_id` (`spec_id`),
  KEY `weigh` (`weigh`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='商品规格值表';

-- 商品SKU表(规格组合)
CREATE TABLE IF NOT EXISTS `ba_site_score_goods_sku` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `goods_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '商品ID',
  `sku_code` varchar(100) NOT NULL DEFAULT '' COMMENT 'SKU唯一编码',
  `spec_values` text COMMENT '规格值组合(JSON格式,如:[{"spec_id":1,"spec_name":"颜色","value_id":1,"value_name":"红色"},{"spec_id":2,"spec_name":"尺寸","value_id":1,"value_name":"S"}])',
  `price` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT 'SKU价格(积分)',
  `stock` int(10) unsigned NOT NULL DEFAULT '0' COMMENT 'SKU库存',
  `status` varchar(30) NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `sku_code` (`sku_code`),
  KEY `goods_id` (`goods_id`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='商品SKU表';

-- 用户地址表
CREATE TABLE IF NOT EXISTS `ba_site_user_address` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '用户ID',
  `receiver_name` varchar(50) NOT NULL DEFAULT '' COMMENT '收货人姓名',
  `receiver_mobile` varchar(20) NOT NULL DEFAULT '' COMMENT '收货人手机号',
  `city` varchar(100) NOT NULL DEFAULT '' COMMENT '城市选择',
  `address` varchar(255) NOT NULL DEFAULT '' COMMENT '详细地址',
  `postal_code` varchar(10) NOT NULL DEFAULT '' COMMENT '邮政编码',
  `is_default` tinyint(1) unsigned NOT NULL DEFAULT '0' COMMENT '是否默认地址:0=否,1=是',
  `status` varchar(30) NOT NULL DEFAULT 'enable' COMMENT '状态:enable=启用,disable=禁用',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `is_default` (`is_default`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户地址表';

-- 积分商城订单表
CREATE TABLE IF NOT EXISTS `ba_site_score_order` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `order_no` varchar(50) NOT NULL DEFAULT '' COMMENT '订单号',
  `user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '用户ID',
  `address_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '收货地址ID',
  `goods_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '商品ID',
  `sku_code` varchar(100) NOT NULL DEFAULT '' COMMENT 'SKU唯一编码',
  `goods_name` varchar(100) NOT NULL DEFAULT '' COMMENT '商品名称',
  `spec_info` varchar(255) NOT NULL DEFAULT '' COMMENT '规格信息(如:红色/S)',
  `price` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '单价(积分)',
  `quantity` int(10) unsigned NOT NULL DEFAULT '1' COMMENT '购买数量',
  `freight` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '运费(元,实际金额)',
  `total_score` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '总积分(仅商品价格,不含运费)',
  `receiver_name` varchar(50) NOT NULL DEFAULT '' COMMENT '收货人姓名',
  `receiver_mobile` varchar(20) NOT NULL DEFAULT '' COMMENT '收货人手机号',
  `receiver_address` varchar(255) NOT NULL DEFAULT '' COMMENT '收货地址',
  `order_status` varchar(30) NOT NULL DEFAULT 'unpaid' COMMENT '订单状态:unpaid=待支付,pending=待发货,shipped=已发货,completed=已完成,cancelled=已取消',
  `refund_status` varchar(30) NOT NULL DEFAULT 'none' COMMENT '退款状态:none=无退款,applying=申请中,approved=已同意,rejected=已拒绝,refunded=已退款',
  `refund_reason` varchar(255) NOT NULL DEFAULT '' COMMENT '退款原因',
  `refund_score` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '退款积分',
  `refund_freight` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '退款运费(元)',
  `refund_time` bigint(16) unsigned DEFAULT NULL COMMENT '退款时间',
  `express_company_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '快递公司ID',
  `express_no` varchar(50) NOT NULL DEFAULT '' COMMENT '快递单号',
  `ship_time` bigint(16) unsigned DEFAULT NULL COMMENT '发货时间',
  `complete_time` bigint(16) unsigned DEFAULT NULL COMMENT '完成时间',
  `create_time` bigint(16) unsigned DEFAULT NULL COMMENT '创建时间',
  `update_time` bigint(16) unsigned DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `order_no` (`order_no`),
  KEY `user_id` (`user_id`),
  KEY `address_id` (`address_id`),
  KEY `goods_id` (`goods_id`),
  KEY `sku_code` (`sku_code`),
  KEY `order_status` (`order_status`),
  KEY `refund_status` (`refund_status`),
  KEY `express_company_id` (`express_company_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='积分商城订单表';
