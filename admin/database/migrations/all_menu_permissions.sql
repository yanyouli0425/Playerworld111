-- 所有模块菜单权限配置
-- 执行时间：2025-01-XX
-- 说明：包含所有业务模块的菜单和按钮权限配置，可直接复制执行
-- 所有 ID 从 2000 开始

SET @nowTime = UNIX_TIMESTAMP();

-- ============================================
-- 1. 启动页/引导页管理 (ID: 2000-2006)
-- ============================================
-- 启动页/引导页管理目录
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2000, 0, 'menu_dir', '启动页/引导页', 'splash/guide', 'splash/guide', 'el-icon-Picture', 70, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 启动页/引导页管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2001, 2000, 'menu', '启动页/引导页管理', 'splash/guide/index', 'splash/guide/index', 'el-icon-Picture', 'tab', '/src/views/backend/splash/guide/index.vue', 1, 99, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 启动页/引导页管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2002, 2001, 'button', '查看', 'splash/guide/index', @nowTime, @nowTime),
(2003, 2001, 'button', '添加', 'splash/guide/index/add', @nowTime, @nowTime),
(2004, 2001, 'button', '编辑', 'splash/guide/index/edit', @nowTime, @nowTime),
(2005, 2001, 'button', '删除', 'splash/guide/index/del', @nowTime, @nowTime),
(2006, 2001, 'button', '快速排序', 'splash/guide/index/sortable', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- ============================================
-- 2. 轮播图管理 (ID: 2007-2013)
-- ============================================
-- 轮播图管理目录
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2007, 0, 'menu_dir', '轮播图管理', 'banner', 'banner', 'el-icon-Picture', 80, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 轮播图管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2008, 2007, 'menu', '轮播图管理', 'banner/index', 'banner/index', 'el-icon-Picture', 'tab', '/src/views/backend/banner/index.vue', 1, 99, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 轮播图管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2009, 2008, 'button', '查看', 'banner/index', @nowTime, @nowTime),
(2010, 2008, 'button', '添加', 'banner/index/add', @nowTime, @nowTime),
(2011, 2008, 'button', '编辑', 'banner/index/edit', @nowTime, @nowTime),
(2012, 2008, 'button', '删除', 'banner/index/del', @nowTime, @nowTime),
(2013, 2008, 'button', '快速排序', 'banner/index/sortable', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- ============================================
-- 3. 协议政策管理 (ID: 2014-2020)
-- ============================================
-- 协议政策管理目录
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2014, 0, 'menu_dir', '协议政策', 'agreement', 'agreement', 'el-icon-Document', 90, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 协议政策管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2015, 2014, 'menu', '协议政策管理', 'agreement/index', 'agreement/index', 'el-icon-Document', 'tab', '/src/views/backend/agreement/index.vue', 1, 99, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 协议政策管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2016, 2015, 'button', '查看', 'agreement/index', @nowTime, @nowTime),
(2017, 2015, 'button', '添加', 'agreement/index/add', @nowTime, @nowTime),
(2018, 2015, 'button', '编辑', 'agreement/index/edit', @nowTime, @nowTime),
(2019, 2015, 'button', '删除', 'agreement/index/del', @nowTime, @nowTime),
(2020, 2015, 'button', '快速排序', 'agreement/index/sortable', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- ============================================
-- 4. 用户标签管理 (ID: 2021-2044)
-- ============================================
-- 用户标签管理目录
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2021, 0, 'menu_dir', '用户标签管理', 'user/tag', 'user/tag', 'el-icon-CollectionTag', 80, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 标签管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2022, 2021, 'menu', '标签管理', 'user/tag/index', 'user/tag/index', 'el-icon-CollectionTag', 'tab', '/src/views/backend/user/tag/index.vue', 1, 99, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 标签管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2023, 2022, 'button', '查看', 'user/tag/index', @nowTime, @nowTime),
(2024, 2022, 'button', '添加', 'user/tag/index/add', @nowTime, @nowTime),
(2025, 2022, 'button', '编辑', 'user/tag/index/edit', @nowTime, @nowTime),
(2026, 2022, 'button', '删除', 'user/tag/index/del', @nowTime, @nowTime),
(2027, 2022, 'button', '统计', 'user/tag/index/statistics', @nowTime, @nowTime),
(2028, 2022, 'button', '快速排序', 'user/tag/index/sortable', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 行为类型管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2029, 2021, 'menu', '行为类型管理', 'user/behaviorType', 'user/behaviorType', 'el-icon-Operation', 'tab', '/src/views/backend/user/behaviorType/index.vue', 1, 98, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 行为类型管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2030, 2029, 'button', '查看', 'user/behaviorType/index', @nowTime, @nowTime),
(2031, 2029, 'button', '添加', 'user/behaviorType/add', @nowTime, @nowTime),
(2032, 2029, 'button', '编辑', 'user/behaviorType/edit', @nowTime, @nowTime),
(2033, 2029, 'button', '删除', 'user/behaviorType/del', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 映射配置管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2034, 2021, 'menu', '映射配置管理', 'user/behaviorTagMapping', 'user/behaviorTagMapping', 'el-icon-Connection', 'tab', '/src/views/backend/user/behaviorTagMapping/index.vue', 1, 97, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 映射配置管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2035, 2034, 'button', '查看', 'user/behaviorTagMapping/index', @nowTime, @nowTime),
(2036, 2034, 'button', '添加', 'user/behaviorTagMapping/add', @nowTime, @nowTime),
(2037, 2034, 'button', '编辑', 'user/behaviorTagMapping/edit', @nowTime, @nowTime),
(2038, 2034, 'button', '删除', 'user/behaviorTagMapping/del', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 用户标签查看菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2040, 2021, 'menu', '用户标签查看', 'user/tagWeight', 'user/tagWeight', 'el-icon-View', 'tab', '/src/views/backend/user/tagWeight/index.vue', 1, 96, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 用户标签查看按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2041, 2040, 'button', '查看', 'user/tagWeight/index', @nowTime, @nowTime),
(2042, 2040, 'button', '调整权重', 'user/tagWeight/adjustWeight', @nowTime, @nowTime),
(2043, 2040, 'button', '重置标签', 'user/tagWeight/resetTag', @nowTime, @nowTime),
(2044, 2040, 'button', '获取用户标签', 'user/tagWeight/getUserTags', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 全局权重规则配置菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2045, 2021, 'menu', '全局权重规则配置', 'user/tagWeightRule/index', 'user/tagWeightRule/index', 'el-icon-Setting', 'tab', '/src/views/backend/user/tagWeightRule/index.vue', 1, 95, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 全局权重规则配置按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2046, 2045, 'button', '查看', 'user/tagWeightRule/index', @nowTime, @nowTime),
(2047, 2045, 'button', '编辑', 'user/tagWeightRule/index/edit', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 标签统计菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2048, 2021, 'menu', '标签统计', 'user/tagStat/index', 'user/tagStat/index', 'el-icon-DataAnalysis', 'tab', '/src/views/backend/user/tagStat/index.vue', 1, 94, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 标签统计按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2049, 2048, 'button', '查看', 'user/tagStat/index', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- ============================================
-- 5. 游戏管理 (ID: 2050-2062)
-- ============================================
-- 游戏管理目录
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2050, 0, 'menu_dir', '游戏管理', 'game', 'game', 'el-icon-Trophy', 60, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 游戏分类管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2051, 2050, 'menu', '游戏分类管理', 'game/category', 'game/category', 'el-icon-Folder', 'tab', '/src/views/backend/game/category/index.vue', 1, 99, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 游戏分类管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2052, 2051, 'button', '查看', 'game/category/index', @nowTime, @nowTime),
(2053, 2051, 'button', '添加', 'game/category/add', @nowTime, @nowTime),
(2054, 2051, 'button', '编辑', 'game/category/edit', @nowTime, @nowTime),
(2055, 2051, 'button', '删除', 'game/category/del', @nowTime, @nowTime),
(2056, 2051, 'button', '快速排序', 'game/category/sortable', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 游戏管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2057, 2050, 'menu', '游戏管理', 'game/index', 'game/index', 'el-icon-Trophy', 'tab', '/src/views/backend/game/game/index.vue', 1, 98, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 游戏管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2356, 2057, 'button', '查看', 'game/index', @nowTime, @nowTime),
(2357, 2057, 'button', '添加', 'game/index/add', @nowTime, @nowTime),
(2358, 2057, 'button', '编辑', 'game/index/edit', @nowTime, @nowTime),
(2359, 2057, 'button', '删除', 'game/index/del', @nowTime, @nowTime),
(2360, 2057, 'button', '快速排序', 'game/index/sortable', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- ============================================
-- 6. VIP管理 (ID: 2058-2072)
-- ============================================
-- VIP管理目录
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2058, 0, 'menu_dir', 'VIP管理', 'vip', 'vip', 'el-icon-Star', 70, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- VIP会员管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2059, 2058, 'menu', 'VIP会员管理', 'vip/index', 'vip/index', 'el-icon-Star', 'tab', '/src/views/backend/vip/vip/index.vue', 1, 99, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- VIP会员管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2060, 2059, 'button', '查看', 'vip/index', @nowTime, @nowTime),
(2061, 2059, 'button', '添加', 'vip/index/add', @nowTime, @nowTime),
(2062, 2059, 'button', '编辑', 'vip/index/edit', @nowTime, @nowTime),
(2063, 2059, 'button', '删除', 'vip/index/del', @nowTime, @nowTime),
(2064, 2059, 'button', '快速排序', 'vip/index/sortable', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 会员权益管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2065, 2058, 'menu', '会员权益管理', 'vip/benefit', 'vip/benefit', 'el-icon-Gift', 'tab', '/src/views/backend/vip/benefit/index.vue', 1, 98, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 会员权益管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2066, 2065, 'button', '查看', 'vip/benefit/index', @nowTime, @nowTime),
(2067, 2065, 'button', '添加', 'vip/benefit/add', @nowTime, @nowTime),
(2068, 2065, 'button', '编辑', 'vip/benefit/edit', @nowTime, @nowTime),
(2069, 2065, 'button', '删除', 'vip/benefit/del', @nowTime, @nowTime),
(2070, 2065, 'button', '快速排序', 'vip/benefit/sortable', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- VIP订单管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2071, 2058, 'menu', 'VIP订单管理', 'vip/order', 'vip/order', 'el-icon-Document', 'tab', '/src/views/backend/vip/order/index.vue', 1, 97, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- VIP订单管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2072, 2071, 'button', '查看', 'vip/order/index', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- ============================================
-- 7. 帖子管理 (ID: 2073-2095)
-- ============================================
-- 帖子管理目录
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2073, 0, 'menu_dir', '帖子管理', 'post', 'post', 'el-icon-Document', 70, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 帖子管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2074, 2073, 'menu', '帖子管理', 'post/index', 'post/index', 'el-icon-Document', 'tab', '/src/views/backend/post/post/index.vue', 1, 99, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 帖子管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2075, 2074, 'button', '查看', 'post/index', @nowTime, @nowTime),
(2076, 2074, 'button', '添加', 'post/index/add', @nowTime, @nowTime),
(2077, 2074, 'button', '编辑', 'post/index/edit', @nowTime, @nowTime),
(2078, 2074, 'button', '删除', 'post/index/del', @nowTime, @nowTime),
(2079, 2074, 'button', '审核', 'post/index/audit', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 评论管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2080, 2073, 'menu', '评论管理', 'post/comment', 'post/comment', 'el-icon-ChatLineRound', 'tab', '/src/views/backend/post/comment/index.vue', 1, 98, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 评论管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2081, 2080, 'button', '查看', 'post/comment/index', @nowTime, @nowTime),
(2082, 2080, 'button', '审核', 'post/comment/audit', @nowTime, @nowTime),
(2083, 2080, 'button', '删除', 'post/comment/del', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 用户标签管理菜单（帖子模块下的）
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2084, 2073, 'menu', '用户标签管理', 'post/userTag', 'post/userTag', 'el-icon-CollectionTag', 'tab', '/src/views/backend/post/userTag/index.vue', 1, 97, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 用户标签管理按钮权限（帖子模块下的）
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2085, 2084, 'button', '查看', 'post/userTag/index', @nowTime, @nowTime),
(2086, 2084, 'button', '添加', 'post/userTag/add', @nowTime, @nowTime),
(2087, 2084, 'button', '编辑', 'post/userTag/edit', @nowTime, @nowTime),
(2088, 2084, 'button', '删除', 'post/userTag/del', @nowTime, @nowTime),
(2089, 2084, 'button', '审核', 'post/userTag/audit', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 广告管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2090, 2073, 'menu', '广告管理', 'ad', 'ad', 'el-icon-Promotion', 'tab', '/src/views/backend/ad/index.vue', 1, 96, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 广告管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2091, 2090, 'button', '查看', 'ad/index', @nowTime, @nowTime),
(2092, 2090, 'button', '添加', 'ad/add', @nowTime, @nowTime),
(2093, 2090, 'button', '编辑', 'ad/edit', @nowTime, @nowTime),
(2094, 2090, 'button', '删除', 'ad/del', @nowTime, @nowTime),
(2095, 2090, 'button', '快速排序', 'ad/sortable', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- ============================================
-- 积分商城管理 (ID: 2096-2125)
-- ============================================
-- 积分商城管理目录
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2096, 0, 'menu_dir', '积分商城', 'scoreMall', 'scoreMall', 'el-icon-ShoppingBag', 90, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 商品分类管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2097, 2096, 'menu', '商品分类', 'scoreMall/category', 'scoreMall/category', 'el-icon-Folder', 'tab', '/src/views/backend/scoreMall/category/index.vue', 1, 99, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 商品分类管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2098, 2097, 'button', '查看', 'scoreMall/category', @nowTime, @nowTime),
(2099, 2097, 'button', '添加', 'scoreMall/category/add', @nowTime, @nowTime),
(2100, 2097, 'button', '编辑', 'scoreMall/category/edit', @nowTime, @nowTime),
(2101, 2097, 'button', '删除', 'scoreMall/category/del', @nowTime, @nowTime),
(2102, 2097, 'button', '快速排序', 'scoreMall/category/sortable', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 商品管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2103, 2096, 'menu', '商品管理', 'scoreMall/goods', 'scoreMall/goods', 'el-icon-Goods', 'tab', '/src/views/backend/scoreMall/goods/index.vue', 1, 98, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 商品管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2104, 2103, 'button', '查看', 'scoreMall/goods', @nowTime, @nowTime),
(2105, 2103, 'button', '添加', 'scoreMall/goods/add', @nowTime, @nowTime),
(2106, 2103, 'button', '编辑', 'scoreMall/goods/edit', @nowTime, @nowTime),
(2107, 2103, 'button', '删除', 'scoreMall/goods/del', @nowTime, @nowTime),
(2108, 2103, 'button', '快速排序', 'scoreMall/goods/sortable', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 订单管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2109, 2096, 'menu', '订单管理', 'scoreMall/order', 'scoreMall/order', 'el-icon-Document', 'tab', '/src/views/backend/scoreMall/order/index.vue', 1, 97, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 订单管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2110, 2109, 'button', '查看', 'scoreMall/order', @nowTime, @nowTime),
(2111, 2109, 'button', '发货', 'scoreMall/order/ship', @nowTime, @nowTime),
(2112, 2109, 'button', '取消', 'scoreMall/order/cancel', @nowTime, @nowTime),
(2113, 2109, 'button', '完成', 'scoreMall/order/complete', @nowTime, @nowTime),
(2114, 2109, 'button', '同意退款', 'scoreMall/order/approveRefund', @nowTime, @nowTime),
(2115, 2109, 'button', '拒绝退款', 'scoreMall/order/rejectRefund', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 快递公司管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2116, 2096, 'menu', '快递公司管理', 'scoreMall/expressCompany', 'scoreMall/expressCompany', 'el-icon-Truck', 'tab', '/src/views/backend/scoreMall/expressCompany/index.vue', 1, 96, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 快递公司管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2117, 2116, 'button', '查看', 'scoreMall/expressCompany', @nowTime, @nowTime),
(2118, 2116, 'button', '添加', 'scoreMall/expressCompany/add', @nowTime, @nowTime),
(2119, 2116, 'button', '编辑', 'scoreMall/expressCompany/edit', @nowTime, @nowTime),
(2120, 2116, 'button', '删除', 'scoreMall/expressCompany/del', @nowTime, @nowTime),
(2121, 2116, 'button', '快速排序', 'scoreMall/expressCompany/sortable', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- ============================================
-- 用户地址管理 (ID: 2122-2126)
-- ============================================
-- 用户地址管理菜单（会员管理下）
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2122, 21, 'menu', '用户地址管理', 'user/address', 'user/address', 'el-icon-Location', 'tab', '/src/views/backend/user/address/index.vue', 1, 93, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 用户地址管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2123, 2122, 'button', '查看', 'user/address', @nowTime, @nowTime),
(2124, 2122, 'button', '添加', 'user/address/add', @nowTime, @nowTime),
(2125, 2122, 'button', '编辑', 'user/address/edit', @nowTime, @nowTime),
(2126, 2122, 'button', '删除', 'user/address/del', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- ============================================
-- 用户资料审核管理 (ID: 2146-2153)
-- ============================================
-- 用户资料审核管理菜单（会员管理下）
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2146, 21, 'menu', '用户资料审核', 'user/profileAudit', 'user/profileAudit', 'el-icon-Picture', 'tab', '/src/views/backend/user/profileAudit/index.vue', 1, 92, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 用户资料审核管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2147, 2146, 'button', '查看', 'user/profileAudit', @nowTime, @nowTime),
(2148, 2146, 'button', '审核通过', 'user/profileAudit/auditPass', @nowTime, @nowTime),
(2149, 2146, 'button', '审核拒绝', 'user/profileAudit/auditReject', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- ============================================
-- 陪玩管理 (ID: 2150-2168)
-- ============================================
-- 陪玩管理目录
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2150, 0, 'menu_dir', '陪玩管理', 'accompany', 'accompany', 'el-icon-User', 50, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 陪玩类型管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2151, 2150, 'menu', '陪玩类型管理', 'accompany/type', 'accompany/type', 'el-icon-Folder', 'tab', '/src/views/backend/accompany/type/index.vue', 1, 99, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 陪玩类型管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2152, 2151, 'button', '查看', 'accompany/type', @nowTime, @nowTime),
(2153, 2151, 'button', '添加', 'accompany/type/add', @nowTime, @nowTime),
(2154, 2151, 'button', '编辑', 'accompany/type/edit', @nowTime, @nowTime),
(2155, 2151, 'button', '删除', 'accompany/type/del', @nowTime, @nowTime),
(2156, 2151, 'button', '快速排序', 'accompany/type/sortable', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 陪玩管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2157, 2150, 'menu', '陪玩管理', 'accompany/index', 'accompany/index', 'el-icon-User', 'tab', '/src/views/backend/accompany/index.vue', 1, 98, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 陪玩管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2158, 2157, 'button', '查看', 'accompany/index', @nowTime, @nowTime),
(2159, 2157, 'button', '添加', 'accompany/index/add', @nowTime, @nowTime),
(2160, 2157, 'button', '编辑', 'accompany/index/edit', @nowTime, @nowTime),
(2161, 2157, 'button', '删除', 'accompany/index/del', @nowTime, @nowTime),
(2162, 2157, 'button', '审核通过', 'accompany/index/auditPass', @nowTime, @nowTime),
(2163, 2157, 'button', '审核拒绝', 'accompany/index/auditReject', @nowTime, @nowTime),
(2323, 2157, 'button', '管理保证金', 'accompany/index/manageDeposit', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 游戏认证管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2164, 2150, 'menu', '游戏认证管理', 'accompany/gameAuth', 'accompany/gameAuth', 'el-icon-CircleCheck', 'tab', '/src/views/backend/accompany/gameAuth/index.vue', 1, 97, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 游戏认证管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2165, 2164, 'button', '查看', 'accompany/gameAuth', @nowTime, @nowTime),
(2166, 2164, 'button', '审核通过', 'accompany/gameAuth/auditPass', @nowTime, @nowTime),
(2167, 2164, 'button', '审核拒绝', 'accompany/gameAuth/auditReject', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 游戏名片管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2168, 2150, 'menu', '游戏名片管理', 'accompany/gameCard', 'accompany/gameCard', 'el-icon-Postcard', 'tab', '/src/views/backend/accompany/gameCard/index.vue', 1, 96, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 游戏名片管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2169, 2168, 'button', '查看', 'accompany/gameCard', @nowTime, @nowTime),
(2170, 2168, 'button', '编辑', 'accompany/gameCard/edit', @nowTime, @nowTime),
(2171, 2168, 'button', '价格审核通过', 'accompany/gameCard/priceAuditPass', @nowTime, @nowTime),
(2172, 2168, 'button', '价格审核拒绝', 'accompany/gameCard/priceAuditReject', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 评价管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2182, 2236, 'menu', '评价管理', 'accompany/review', 'accompany/review', 'el-icon-Star', 'tab', '/src/views/backend/accompany/review/index.vue', 1, 95, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 评价管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2183, 2182, 'button', '查看', 'accompany/review', @nowTime, @nowTime),
(2184, 2182, 'button', '审核通过', 'accompany/review/auditPass', @nowTime, @nowTime),
(2185, 2182, 'button', '审核拒绝', 'accompany/review/auditReject', @nowTime, @nowTime),
(2186, 2182, 'button', '删除', 'accompany/review/del', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 评价标签管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2187, 2236, 'menu', '评价标签管理', 'accompany/reviewTag', 'accompany/reviewTag', 'el-icon-CollectionTag', 'tab', '/src/views/backend/accompany/reviewTag/index.vue', 1, 94, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 评价标签管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2188, 2187, 'button', '查看', 'accompany/reviewTag', @nowTime, @nowTime),
(2189, 2187, 'button', '添加', 'accompany/reviewTag/add', @nowTime, @nowTime),
(2190, 2187, 'button', '编辑', 'accompany/reviewTag/edit', @nowTime, @nowTime),
(2191, 2187, 'button', '删除', 'accompany/reviewTag/del', @nowTime, @nowTime),
(2192, 2187, 'button', '快速排序', 'accompany/reviewTag/sortable', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 用户陪玩权益管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2202, 2150, 'menu', '用户陪玩权益', 'accompany/benefit', 'accompany/benefit', 'el-icon-Gift', 'tab', '/src/views/backend/accompany/benefit/index.vue', 1, 93, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 用户陪玩权益管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2203, 2202, 'button', '查看', 'accompany/benefit', @nowTime, @nowTime),
(2204, 2202, 'button', '添加', 'accompany/benefit/add', @nowTime, @nowTime),
(2205, 2202, 'button', '编辑', 'accompany/benefit/edit', @nowTime, @nowTime),
(2206, 2202, 'button', '删除', 'accompany/benefit/del', @nowTime, @nowTime),
(2207, 2202, 'button', '快速排序', 'accompany/benefit/sortable', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- ============================================
-- 8. 热门搜索管理 (ID: 2208-2220)
-- ============================================
-- 热门搜索管理目录
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2208, 0, 'menu_dir', '热门搜索', 'hotSearch', 'hotSearch', 'el-icon-Search', 60, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 热门搜索管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2209, 2208, 'menu', '热门搜索管理', 'hotSearch/index', 'hotSearch/index', 'el-icon-Search', 'tab', '/src/views/backend/hotSearch/index.vue', 1, 99, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 热门搜索管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2210, 2209, 'button', '查看', 'hotSearch/index', @nowTime, @nowTime),
(2211, 2209, 'button', '添加', 'hotSearch/index/add', @nowTime, @nowTime),
(2212, 2209, 'button', '编辑', 'hotSearch/index/edit', @nowTime, @nowTime),
(2213, 2209, 'button', '删除', 'hotSearch/index/del', @nowTime, @nowTime),
(2214, 2209, 'button', '审核通过', 'hotSearch/index/audit', @nowTime, @nowTime),
(2215, 2209, 'button', '审核拒绝', 'hotSearch/index/audit', @nowTime, @nowTime),
(2216, 2209, 'button', '快速排序', 'hotSearch/index/sortable', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- ============================================
-- 9. 优惠券管理 (ID: 2221-2233)
-- ============================================
-- 优惠券管理目录
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2221, 0, 'menu_dir', '优惠券管理', 'coupon', 'coupon', 'el-icon-Ticket', 50, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 优惠券管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2222, 2221, 'menu', '优惠券管理', 'coupon/index', 'coupon/index', 'el-icon-Ticket', 'tab', '/src/views/backend/coupon/index.vue', 1, 99, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 优惠券管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2223, 2222, 'button', '查看', 'coupon/index', @nowTime, @nowTime),
(2224, 2222, 'button', '添加', 'coupon/index/add', @nowTime, @nowTime),
(2225, 2222, 'button', '编辑', 'coupon/index/edit', @nowTime, @nowTime),
(2226, 2222, 'button', '删除', 'coupon/index/del', @nowTime, @nowTime),
(2227, 2222, 'button', '快速排序', 'coupon/index/sortable', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 优惠券活动管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2228, 2221, 'menu', '优惠券活动', 'coupon/activity', 'coupon/activity', 'el-icon-Promotion', 'tab', '/src/views/backend/coupon/activity/index.vue', 1, 98, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 优惠券活动管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2229, 2228, 'button', '查看', 'coupon/activity', @nowTime, @nowTime),
(2230, 2228, 'button', '添加', 'coupon/activity/add', @nowTime, @nowTime),
(2231, 2228, 'button', '编辑', 'coupon/activity/edit', @nowTime, @nowTime),
(2232, 2228, 'button', '删除', 'coupon/activity/del', @nowTime, @nowTime),
(2233, 2228, 'button', '快速排序', 'coupon/activity/sortable', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 用户优惠券管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2234, 2221, 'menu', '用户优惠券', 'coupon/userCoupon', 'coupon/userCoupon', 'el-icon-User', 'tab', '/src/views/backend/coupon/userCoupon/index.vue', 1, 97, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 用户优惠券管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2235, 2234, 'button', '查看', 'coupon/userCoupon', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- ============================================
-- 10. 陪玩订单管理 (ID: 2236-2242)
-- ============================================
-- 陪玩订单管理目录
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2236, 0, 'menu_dir', '订单管理', 'order', 'order', 'el-icon-ShoppingBag', 40, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 陪玩订单管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2237, 2236, 'menu', '陪玩订单', 'order/accompany', 'order/accompany', 'el-icon-ShoppingBag', 'tab', '/src/views/backend/order/accompany/index.vue', 1, 99, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 陪玩订单管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2238, 2237, 'button', '查看', 'order/accompany', @nowTime, @nowTime),
(2239, 2237, 'button', '编辑', 'order/accompany/edit', @nowTime, @nowTime),
(2240, 2237, 'button', '删除', 'order/accompany/del', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 售后订单管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2346, 2236, 'menu', '售后订单', 'order/afterSale', 'order/afterSale', 'el-icon-Service', 'tab', '/src/views/backend/order/afterSale/index.vue', 1, 98, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 售后订单管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2347, 2346, 'button', '查看', 'order/afterSale', @nowTime, @nowTime),
(2348, 2346, 'button', '处理', 'order/afterSale/process', @nowTime, @nowTime),
(2765, 2346, 'button', '售后详情', 'order/afterSale/detail', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- ============================================
-- 11. 用户收益管理 (ID: 2241-2265)
-- ============================================
-- 用户收益管理目录
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2241, 0, 'menu_dir', '用户收益管理', 'user/income', 'user/income', 'el-icon-Money', 35, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 用户收益记录管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2242, 2241, 'menu', '收益记录', 'user/incomeLog', 'user/incomeLog', 'el-icon-Document', 'tab', '/src/views/backend/user/incomeLog/index.vue', 1, 99, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 用户收益记录管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2243, 2242, 'button', '查看', 'user/incomeLog', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 用户收款账户管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2244, 2241, 'menu', '收款账户', 'user/paymentAccount', 'user/paymentAccount', 'el-icon-Wallet', 'tab', '/src/views/backend/user/paymentAccount/index.vue', 1, 98, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 用户收款账户管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2245, 2244, 'button', '查看', 'user/paymentAccount', @nowTime, @nowTime),
(2246, 2244, 'button', '添加', 'user/paymentAccount/add', @nowTime, @nowTime),
(2247, 2244, 'button', '编辑', 'user/paymentAccount/edit', @nowTime, @nowTime),
(2248, 2244, 'button', '删除', 'user/paymentAccount/del', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 用户提现管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2249, 2241, 'menu', '提现管理', 'user/withdraw', 'user/withdraw', 'el-icon-CreditCard', 'tab', '/src/views/backend/user/withdraw/index.vue', 1, 97, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 用户提现管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2250, 2249, 'button', '查看', 'user/withdraw', @nowTime, @nowTime),
(2251, 2249, 'button', '删除', 'user/withdraw/del', @nowTime, @nowTime),
(2252, 2249, 'button', '审核通过', 'user/withdraw/auditPass', @nowTime, @nowTime),
(2253, 2249, 'button', '审核拒绝', 'user/withdraw/auditReject', @nowTime, @nowTime),
(2254, 2249, 'button', '标记已打款', 'user/withdraw/markPaid', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 用户充值订单管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2255, 2241, 'menu', '充值订单', 'user/rechargeOrder', 'user/rechargeOrder', 'el-icon-Wallet', 'tab', '/src/views/backend/user/rechargeOrder/index.vue', 1, 96, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 用户充值订单管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2256, 2255, 'button', '查看', 'user/rechargeOrder', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 分销管理菜单（放在用户收益管理目录下）
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2400, 2241, 'menu', '分销管理', 'distribution/index', 'distribution/index', 'el-icon-Share', 'tab', '/src/views/backend/distribution/index.vue', 1, 95, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 分销管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2401, 2400, 'button', '查看', 'distribution/index', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 客服管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2500, 0, 'menu', '客服管理', 'customerService/index', 'customerService/index', 'el-icon-ChatLineRound', 'tab', '/src/views/backend/customerService/index.vue', 1, 90, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 客服管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2501, 2500, 'button', '查看', 'customerService/index/index', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 客服快捷回复管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2502, 2500, 'menu', '快捷回复管理', 'customerService/quickReply', 'customerService/quickReply', 'el-icon-ChatDotRound', 'tab', '/src/views/backend/customerService/quickReply/index.vue', 1, 89, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 客服快捷回复管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2503, 2502, 'button', '查看', 'customerService/quickReply/index', @nowTime, @nowTime),
(2504, 2502, 'button', '添加', 'customerService/quickReply/add', @nowTime, @nowTime),
(2505, 2502, 'button', '编辑', 'customerService/quickReply/edit', @nowTime, @nowTime),
(2506, 2502, 'button', '删除', 'customerService/quickReply/del', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- ============================================
-- 12. 俱乐部(商家)管理 (ID: 2257-2270)
-- ============================================
-- 俱乐部(商家)管理目录
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2257, 0, 'menu_dir', '俱乐部管理', 'merchant', 'merchant', 'el-icon-OfficeBuilding', 34, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 商家标签管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2258, 2257, 'menu', '俱乐部标签管理', 'merchant/tag', 'merchant/tag', 'el-icon-CollectionTag', 'tab', '/src/views/backend/merchant/tag/index.vue', 1, 99, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 商家标签管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2259, 2258, 'button', '查看', 'merchant/tag', @nowTime, @nowTime),
(2260, 2258, 'button', '添加', 'merchant/tag/add', @nowTime, @nowTime),
(2261, 2258, 'button', '编辑', 'merchant/tag/edit', @nowTime, @nowTime),
(2262, 2258, 'button', '删除', 'merchant/tag/del', @nowTime, @nowTime),
(2263, 2258, 'button', '快速排序', 'merchant/tag/sortable', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 俱乐部入驻管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2264, 2257, 'menu', '俱乐部入驻管理', 'merchant/club', 'merchant/club', 'el-icon-User', 'tab', '/src/views/backend/merchant/club/index.vue', 1, 98, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 俱乐部入驻管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2265, 2264, 'button', '查看', 'merchant/club', @nowTime, @nowTime),
(2266, 2264, 'button', '添加', 'merchant/club/add', @nowTime, @nowTime),
(2267, 2264, 'button', '编辑', 'merchant/club/edit', @nowTime, @nowTime),
(2268, 2264, 'button', '删除', 'merchant/club/del', @nowTime, @nowTime),
(2269, 2264, 'button', '审核通过', 'merchant/club/auditPass', @nowTime, @nowTime),
(2270, 2264, 'button', '审核拒绝', 'merchant/club/auditReject', @nowTime, @nowTime),
(2324, 2264, 'button', '管理保证金', 'merchant/club/manageDeposit', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 俱乐部成员管理菜单（放在俱乐部管理目录下）
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2350, 2257, 'menu', '俱乐部成员', 'accompany/clubMember', 'accompany/clubMember', 'fa fa-users', 'tab', '/src/views/backend/accompany/clubMember/index.vue', 0, 97, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 俱乐部成员管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2351, 2350, 'button', '查看', 'accompany/clubMember/index', @nowTime, @nowTime),
(2352, 2350, 'button', '审核通过', 'accompany/clubMember/auditPass', @nowTime, @nowTime),
(2353, 2350, 'button', '审核拒绝', 'accompany/clubMember/auditReject', @nowTime, @nowTime),
(2354, 2350, 'button', '踢出成员', 'accompany/clubMember/kick', @nowTime, @nowTime),
(2355, 2350, 'button', '删除', 'accompany/clubMember/del', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- ============================================
-- 玩法专区管理 (ID: 2271-2295)
-- ============================================
-- 玩法专区管理目录
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2271, 0, 'menu_dir', '玩法专区', 'gameZone', 'gameZone', 'el-icon-Game', 75, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 玩法专区分类管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2272, 2271, 'menu', '玩法专区分类', 'gameZone/category', 'gameZone/category', 'el-icon-Folder', 'tab', '/src/views/backend/gameZone/category/index.vue', 1, 99, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 玩法专区分类管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2273, 2272, 'button', '查看', 'gameZone/category', @nowTime, @nowTime),
(2274, 2272, 'button', '添加', 'gameZone/category/add', @nowTime, @nowTime),
(2275, 2272, 'button', '编辑', 'gameZone/category/edit', @nowTime, @nowTime),
(2276, 2272, 'button', '删除', 'gameZone/category/del', @nowTime, @nowTime),
(2277, 2272, 'button', '快速排序', 'gameZone/category/sortable', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 玩法专区管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2278, 2271, 'menu', '玩法专区管理', 'gameZone/gameZone', 'gameZone/gameZone', 'el-icon-Game', 'tab', '/src/views/backend/gameZone/gameZone/index.vue', 1, 98, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 玩法专区管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2279, 2278, 'button', '查看', 'gameZone/gameZone', @nowTime, @nowTime),
(2280, 2278, 'button', '添加', 'gameZone/gameZone/add', @nowTime, @nowTime),
(2281, 2278, 'button', '编辑', 'gameZone/gameZone/edit', @nowTime, @nowTime),
(2282, 2278, 'button', '删除', 'gameZone/gameZone/del', @nowTime, @nowTime),
(2283, 2278, 'button', '审核通过', 'gameZone/gameZone/auditPass', @nowTime, @nowTime),
(2284, 2278, 'button', '审核拒绝', 'gameZone/gameZone/auditReject', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- ============================================
-- 14. 钻石管理和保证金管理 (ID: 2300-2310)
-- ============================================
-- 钻石充值套餐管理菜单（放在用户收益管理目录下）
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2300, 2241, 'menu', '钻石充值套餐', 'diamond/package', 'diamond/package', 'el-icon-Diamond', 'tab', '/src/views/backend/diamond/package/index.vue', 1, 95, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 钻石充值套餐管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2301, 2300, 'button', '查看', 'diamond/package', @nowTime, @nowTime),
(2302, 2300, 'button', '添加', 'diamond/package/add', @nowTime, @nowTime),
(2303, 2300, 'button', '编辑', 'diamond/package/edit', @nowTime, @nowTime),
(2304, 2300, 'button', '删除', 'diamond/package/del', @nowTime, @nowTime),
(2305, 2300, 'button', '快速排序', 'diamond/package/sortable', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 保证金记录管理菜单（放在用户收益管理目录下）
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2306, 2241, 'menu', '保证金记录', 'deposit/log', 'deposit/log', 'el-icon-Document', 'tab', '/src/views/backend/deposit/log/index.vue', 1, 94, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 保证金记录管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2307, 2306, 'button', '查看', 'deposit/log', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 更新余额变动记录菜单名称（改为钻石变动记录）
UPDATE `ba_admin_rule` 
SET `title` = '钻石变动记录' 
WHERE `name` = 'user/moneyLog' AND `type` = 'menu';

-- ============================================
-- 15. 陪玩手册管理 (ID: 2311-2316)
-- ============================================
-- 陪玩手册管理菜单（放在陪玩管理目录下）
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2311, 2150, 'menu', '陪玩手册', 'accompany/manual', 'accompany/manual', 'el-icon-Document', 'tab', '/src/views/backend/accompany/manual/index.vue', 1, 97, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 陪玩手册管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2312, 2311, 'button', '查看', 'accompany/manual', @nowTime, @nowTime),
(2313, 2311, 'button', '添加', 'accompany/manual/add', @nowTime, @nowTime),
(2314, 2311, 'button', '编辑', 'accompany/manual/edit', @nowTime, @nowTime),
(2315, 2311, 'button', '删除', 'accompany/manual/del', @nowTime, @nowTime),
(2316, 2311, 'button', '快速排序', 'accompany/manual/sortable', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- ============================================
-- 16. 活动/公告管理 (ID: 2325-2346)
-- ============================================
-- 活动/公告目录
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2325, 0, 'menu_dir', '活动/公告', 'activity', 'activity', 'el-icon-Present', 55, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 活动管理菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2326, 2325, 'menu', '活动管理', 'activity/index', 'activity/index', 'el-icon-Present', 'tab', '/src/views/backend/activity/index/index.vue', 1, 99, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 活动管理按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2327, 2326, 'button', '查看', 'activity/index', @nowTime, @nowTime),
(2328, 2326, 'button', '添加', 'activity/index/add', @nowTime, @nowTime),
(2329, 2326, 'button', '编辑', 'activity/index/edit', @nowTime, @nowTime),
(2330, 2326, 'button', '删除', 'activity/index/del', @nowTime, @nowTime),
(2331, 2326, 'button', '开奖', 'activity/index/draw', @nowTime, @nowTime),
(2332, 2326, 'button', '批量发放奖励', 'activity/index/grantAllRewards', @nowTime, @nowTime),
(2333, 2326, 'button', '快速排序', 'activity/index/sortable', @nowTime, @nowTime),
(2334, 2326, 'button', '参与人员', 'activity/index/getRegistrationList', @nowTime, @nowTime),
(2335, 2326, 'button', '发放单个奖励', 'activity/index/grantReward', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 平台公告菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2340, 2325, 'menu', '平台公告', 'announcement/index', 'announcement/index', 'el-icon-Bell', 'tab', '/src/views/backend/announcement/index/index.vue', 1, 98, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 平台公告按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2341, 2340, 'button', '查看', 'announcement/index', @nowTime, @nowTime),
(2342, 2340, 'button', '添加', 'announcement/index/add', @nowTime, @nowTime),
(2343, 2340, 'button', '编辑', 'announcement/index/edit', @nowTime, @nowTime),
(2344, 2340, 'button', '删除', 'announcement/index/del', @nowTime, @nowTime),
(2345, 2340, 'button', '快速排序', 'announcement/index/sortable', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- ============================================
-- 内容分类标签配置 (ID: 2700-2704)
-- ============================================
-- 内容分类标签配置菜单（放在用户标签管理目录下，如果没有用户标签管理目录则创建）
-- 注意：如果已有用户标签管理目录，请将pid改为对应的目录ID

-- 内容分类标签配置菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2700, 2021, 'menu', '内容分类标签配置', 'content/cateTag/index', 'content/cateTag/index', 'el-icon-CollectionTag', 'tab', '/src/views/backend/content/cateTag/index.vue', 1, 99, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 内容分类标签配置按钮权限
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2701, 2700, 'button', '查看', 'content/cateTag/index', @nowTime, @nowTime),
(2702, 2700, 'button', '添加', 'content/cateTag/index/add', @nowTime, @nowTime),
(2703, 2700, 'button', '编辑', 'content/cateTag/index/edit', @nowTime, @nowTime),
(2704, 2700, 'button', '删除', 'content/cateTag/index/del', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 获取 "陪玩订单" 菜单 ID (name = 'order/accompany')
SET @admin_pid = (SELECT id FROM `ba_admin_rule` WHERE `name` = 'order/accompany' LIMIT 1);

-- 插入导出按钮权限
INSERT INTO `ba_admin_rule` (`pid`, `type`, `title`, `name`, `status`, `update_time`, `create_time`) 
SELECT @admin_pid, 'button', '导出', 'order/accompany/export', '1', @nowTime, @nowTime
FROM DUAL
WHERE EXISTS (SELECT 1 FROM `ba_admin_rule` WHERE id = @admin_pid)
AND NOT EXISTS (SELECT 1 FROM `ba_admin_rule` WHERE `name` = 'order/accompany/export');

-- ============================================
-- 官网管理模块 (ID: 2710-2733)
-- ============================================
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2710, 0, 'menu_dir', '官网管理', 'official', 'official', 'el-icon-HomeFilled', 54, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2711, 2710, 'menu', '活动管理', 'official/activity/index', 'official/activity/index', 'el-icon-Calendar', 'tab', '/src/views/backend/official/activity/index.vue', 1, 99, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2712, 2711, 'button', '查看', 'official/activity/index', @nowTime, @nowTime),
(2713, 2711, 'button', '添加', 'official/activity/index/add', @nowTime, @nowTime),
(2714, 2711, 'button', '编辑', 'official/activity/index/edit', @nowTime, @nowTime),
(2715, 2711, 'button', '删除', 'official/activity/index/del', @nowTime, @nowTime),
(2716, 2711, 'button', '快速排序', 'official/activity/index/sortable', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2717, 2710, 'menu', '帮助中心', 'official/help/index', 'official/help/index', 'el-icon-Document', 'tab', '/src/views/backend/official/help/index.vue', 1, 98, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2718, 2717, 'button', '查看', 'official/help/index', @nowTime, @nowTime),
(2719, 2717, 'button', '添加', 'official/help/index/add', @nowTime, @nowTime),
(2720, 2717, 'button', '编辑', 'official/help/index/edit', @nowTime, @nowTime),
(2721, 2717, 'button', '删除', 'official/help/index/del', @nowTime, @nowTime),
(2722, 2717, 'button', '快速排序', 'official/help/index/sortable', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2723, 2710, 'menu', '轮播图管理', 'official/banner/index', 'official/banner/index', 'el-icon-Picture', 'tab', '/src/views/backend/official/banner/index.vue', 1, 97, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2724, 2723, 'button', '查看', 'official/banner/index', @nowTime, @nowTime),
(2725, 2723, 'button', '添加', 'official/banner/index/add', @nowTime, @nowTime),
(2726, 2723, 'button', '编辑', 'official/banner/index/edit', @nowTime, @nowTime),
(2727, 2723, 'button', '删除', 'official/banner/index/del', @nowTime, @nowTime),
(2728, 2723, 'button', '快速排序', 'official/banner/index/sortable', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2729, 2710, 'menu', '下载链接', 'official/download/index', 'official/download/index', 'el-icon-Link', 'tab', '/src/views/backend/official/download/index.vue', 1, 96, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2730, 2729, 'button', '查看', 'official/download/index', @nowTime, @nowTime),
(2731, 2729, 'button', '编辑', 'official/download/index/edit', @nowTime, @nowTime),
(2732, 2729, 'button', '删除', 'official/download/index/del', @nowTime, @nowTime),
(2733, 2729, 'button', '快速排序', 'official/download/index/sortable', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 官网信息 (ID: 2740-2742)
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2740, 2710, 'menu', '官网信息', 'official/info/index', 'official/info/index', 'el-icon-InfoFilled', 'tab', '/src/views/backend/official/info/index.vue', 1, 95, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2741, 2740, 'button', '查看', 'official/info/index', @nowTime, @nowTime),
(2742, 2740, 'button', '编辑', 'official/info/index/edit', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 财务管理: 平台资金明细、俱乐部资金明细 (ID: 2750-2757)
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2750, 0, 'menu_dir', '财务管理', 'finance', 'finance', 'el-icon-Wallet', 52, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2751, 2750, 'menu', '平台资金明细', 'finance/platformIncomeLog/index', 'finance/platformIncomeLog/index', 'el-icon-Coin', 'tab', '/src/views/backend/finance/platformIncomeLog/index.vue', 1, 99, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2752, 2751, 'button', '查看', 'finance/platformIncomeLog/index', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2753, 2750, 'menu', '俱乐部资金明细', 'finance/merchantMoneyLog/index', 'finance/merchantMoneyLog/index', 'el-icon-OfficeBuilding', 'tab', '/src/views/backend/finance/merchantMoneyLog/index.vue', 1, 98, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2754, 2753, 'button', '查看', 'finance/merchantMoneyLog/index', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 系统消息 (ID:2760,2762-2764)。说明:「接收平台订单消息通知」权限名 routine/backendOrderNotify/receive 与 BackendNotifyPushService 一致,挂在消息历史下,非独立菜单
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2760, 0, 'menu_dir', '系统消息', 'routine', 'routine', 'el-icon-Bell', 51, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 系统消息-消息历史 (须先于 2762 插入)
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2763, 2760, 'menu', '消息历史', 'routine/backendNotifyHistory/index', 'routine/backendNotifyHistory/index', 'el-icon-Message', 'tab', '/src/views/backend/routine/backendNotifyHistory/index.vue', 1, 55, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2764, 2763, 'button', '查看', 'routine/backendNotifyHistory/index', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2762, 2763, 'button', '接收平台订单消息通知', 'routine/backendOrderNotify/receive', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 从旧版升级:曾存在的「后台通知说明」空菜单 id=2761,删除并把 2762 父级改为消息历史(若已执行新脚本可忽略报错)
DELETE FROM `ba_admin_rule` WHERE `id` = 2761;
UPDATE `ba_admin_rule` SET `pid` = 2763 WHERE `id` = 2762;


-- VIP会员管理：查看某套餐下会员列表（按钮权限，与前端 vip/index/members 对应）
SET @nowTime = UNIX_TIMESTAMP();
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2614, 2601, 'button', '会员列表', 'vip/index/members', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 首页推荐位：俱乐部(新店开业/首页俱乐部)、陪玩(热门陪玩)按钮权限 (ID: 2796-2798)
SET @nowTime = UNIX_TIMESTAMP();
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2796, 2264, 'button', '新店开业', 'merchant/club/setNewStore', @nowTime, @nowTime),
(2797, 2264, 'button', '首页俱乐部', 'merchant/club/setHomeClub', @nowTime, @nowTime),
(2798, 2157, 'button', '热门陪玩', 'accompany/index/setHot', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;