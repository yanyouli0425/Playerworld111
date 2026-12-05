-- 首页推荐位字段
-- 俱乐部:新店开业(限3)、首页俱乐部(限4);陪玩:热门陪玩(限3)

-- 俱乐部(商家)表:新店开业、首页俱乐部
ALTER TABLE `ba_site_merchant`
  ADD COLUMN `is_new_store` tinyint(1) NOT NULL DEFAULT '0' COMMENT '是否新店开业:0=否,1=是' AFTER `status`,
  ADD COLUMN `is_home_club` tinyint(1) NOT NULL DEFAULT '0' COMMENT '是否首页俱乐部:0=否,1=是' AFTER `is_new_store`,
  ADD KEY `is_new_store` (`is_new_store`),
  ADD KEY `is_home_club` (`is_home_club`);

-- 陪玩表:热门陪玩
ALTER TABLE `ba_site_accompany`
  ADD COLUMN `is_hot` tinyint(1) NOT NULL DEFAULT '0' COMMENT '是否热门陪玩:0=否,1=是' AFTER `status`,
  ADD KEY `is_hot` (`is_hot`);
