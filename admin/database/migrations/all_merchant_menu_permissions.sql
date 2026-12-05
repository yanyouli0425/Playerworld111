-- ============================================
-- 商家端菜单权限统一管理
-- 说明：所有商家端菜单权限配置统一放在此文件中
-- 表名：ba_site_merchant_rule
-- ============================================

SET @nowTime = UNIX_TIMESTAMP();

-- ============================================
-- 1. 控制台 (ID: 1, 21)
-- ============================================
-- 控制台菜单
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `updatetime`, `createtime`) VALUES
(1, 0, 'menu', '控制台', 'dashboard', 'dashboard', 'fa fa-dashboard', 'tab', '/src/views/merchant/dashboard.vue', 1, 999, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 控制台查看权限
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `status`, `updatetime`, `createtime`) VALUES
(21, 1, 'button', '查看', 'dashboard/index', '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `type`=VALUES(`type`), `title`=VALUES(`title`), `status`=VALUES(`status`), `updatetime`=VALUES(`updatetime`);

-- ============================================
-- 2. 权限管理 (ID: 2-20)
-- ============================================
-- 权限管理目录
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `weigh`, `status`, `updatetime`, `createtime`) VALUES
(2, 0, 'menu_dir', '权限管理', 'auth', 'auth', 'fa fa-group', 100, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 角色组管理菜单
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `updatetime`, `createtime`) VALUES
(3, 2, 'menu', '角色组管理', 'auth/group', 'auth/group', 'fa fa-group', 'tab', '/src/views/merchant/auth/group/index.vue', 1, 99, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 角色组管理按钮权限
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `status`, `updatetime`, `createtime`) VALUES
(4, 3, 'button', '查看', 'auth/group/index', '1', @nowTime, @nowTime),
(5, 3, 'button', '添加', 'auth/group/add', '1', @nowTime, @nowTime),
(6, 3, 'button', '编辑', 'auth/group/edit', '1', @nowTime, @nowTime),
(7, 3, 'button', '删除', 'auth/group/del', '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `type`=VALUES(`type`), `title`=VALUES(`title`), `status`=VALUES(`status`), `updatetime`=VALUES(`updatetime`);

-- 商家管理菜单
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `updatetime`, `createtime`) VALUES
(8, 2, 'menu', '商家管理', 'auth/merchant', 'auth/merchant', 'el-icon-UserFilled', 'tab', '/src/views/merchant/auth/merchant/index.vue', 1, 98, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 商家管理按钮权限
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `status`, `updatetime`, `createtime`) VALUES
(9, 8, 'button', '查看', 'auth/merchant/index', '1', @nowTime, @nowTime),
(10, 8, 'button', '添加', 'auth/merchant/add', '1', @nowTime, @nowTime),
(11, 8, 'button', '编辑', 'auth/merchant/edit', '1', @nowTime, @nowTime),
(12, 8, 'button', '删除', 'auth/merchant/del', '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `type`=VALUES(`type`), `title`=VALUES(`title`), `status`=VALUES(`status`), `updatetime`=VALUES(`updatetime`);

-- 菜单规则管理菜单
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `updatetime`, `createtime`) VALUES
(13, 2, 'menu', '菜单规则管理', 'auth/rule', 'auth/rule', 'el-icon-Grid', 'tab', '/src/views/merchant/auth/rule/index.vue', 1, 97, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 菜单规则管理按钮权限
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `status`, `updatetime`, `createtime`) VALUES
(14, 13, 'button', '查看', 'auth/rule/index', '1', @nowTime, @nowTime),
(15, 13, 'button', '添加', 'auth/rule/add', '1', @nowTime, @nowTime),
(16, 13, 'button', '编辑', 'auth/rule/edit', '1', @nowTime, @nowTime),
(17, 13, 'button', '删除', 'auth/rule/del', '1', @nowTime, @nowTime),
(18, 13, 'button', '快速排序', 'auth/rule/sortable', '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `type`=VALUES(`type`), `title`=VALUES(`title`), `status`=VALUES(`status`), `updatetime`=VALUES(`updatetime`);

-- 操作日志管理菜单
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `updatetime`, `createtime`) VALUES
(19, 2, 'menu', '操作日志', 'auth/merchantLog', 'auth/merchantLog', 'el-icon-List', 'tab', '/src/views/merchant/auth/merchantLog/index.vue', 1, 96, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 操作日志按钮权限
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `status`, `updatetime`, `createtime`) VALUES
(20, 19, 'button', '查看', 'auth/merchantLog/index', '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `type`=VALUES(`type`), `title`=VALUES(`title`), `status`=VALUES(`status`), `updatetime`=VALUES(`updatetime`);

-- ============================================
-- 3. 俱乐部管理 (ID: 22-25)
-- ============================================
-- 俱乐部管理目录
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `weigh`, `status`, `updatetime`, `createtime`) VALUES
(22, 0, 'menu_dir', '俱乐部管理', 'club', 'club', 'el-icon-OfficeBuilding', 95, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 俱乐部资料完善菜单
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `updatetime`, `createtime`) VALUES
(23, 22, 'menu', '俱乐部资料完善', 'club/profile', 'club/profile', 'el-icon-Edit', 'tab', '/src/views/merchant/club/profile/index.vue', 1, 99, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 俱乐部资料完善按钮权限
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `status`, `updatetime`, `createtime`) VALUES
(24, 23, 'button', '查看', 'club/profile/index', '1', @nowTime, @nowTime),
(25, 23, 'button', '保存', 'club/profile/save', '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `type`=VALUES(`type`), `title`=VALUES(`title`), `status`=VALUES(`status`), `updatetime`=VALUES(`updatetime`);

-- 入驻申请菜单
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `updatetime`, `createtime`) VALUES
(43, 22, 'menu', '入驻申请', 'clubMember/apply', 'clubMember/apply', 'fa fa-user-plus', 'tab', '/src/views/merchant/clubMember/apply/index.vue', 0, 60, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 入驻申请按钮权限
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `status`, `updatetime`, `createtime`) VALUES
(44, 43, 'button', '查看', 'clubMember/apply/index', '1', @nowTime, @nowTime),
(45, 43, 'button', '审核通过', 'clubMember/apply/auditPass', '1', @nowTime, @nowTime),
(46, 43, 'button', '审核拒绝', 'clubMember/apply/auditReject', '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `type`=VALUES(`type`), `title`=VALUES(`title`), `status`=VALUES(`status`), `updatetime`=VALUES(`updatetime`);

-- 俱乐部成员菜单
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `updatetime`, `createtime`) VALUES
(47, 22, 'menu', '俱乐部成员', 'clubMember/member', 'clubMember/member', 'fa fa-users', 'tab', '/src/views/merchant/clubMember/member/index.vue', 0, 59, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 俱乐部成员按钮权限
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `status`, `updatetime`, `createtime`) VALUES
(48, 47, 'button', '查看', 'clubMember/member/index', '1', @nowTime, @nowTime),
(49, 47, 'button', '踢出成员', 'clubMember/member/kick', '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `type`=VALUES(`type`), `title`=VALUES(`title`), `status`=VALUES(`status`), `updatetime`=VALUES(`updatetime`);

-- ============================================
-- 4. 玩法专区管理 (ID: 26-32)
-- ============================================
-- 玩法专区管理目录
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `weigh`, `status`, `updatetime`, `createtime`) VALUES
(26, 0, 'menu_dir', '玩法专区', 'gameZone', 'gameZone', 'el-icon-Game', 90, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 玩法专区管理菜单
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `updatetime`, `createtime`) VALUES
(27, 26, 'menu', '玩法专区管理', 'gameZone/gameZone', 'gameZone/gameZone', 'el-icon-Game', 'tab', '/src/views/merchant/gameZone/gameZone/index.vue', 1, 99, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 玩法专区管理按钮权限
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `status`, `updatetime`, `createtime`) VALUES
(28, 27, 'button', '查看', 'gameZone/gameZone/index', '1', @nowTime, @nowTime),
(29, 27, 'button', '添加', 'gameZone/gameZone/add', '1', @nowTime, @nowTime),
(30, 27, 'button', '编辑', 'gameZone/gameZone/edit', '1', @nowTime, @nowTime),
(31, 27, 'button', '删除', 'gameZone/gameZone/del', '1', @nowTime, @nowTime),
(32, 27, 'button', '上下架', 'gameZone/gameZone/toggleStatus', '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `type`=VALUES(`type`), `title`=VALUES(`title`), `status`=VALUES(`status`), `updatetime`=VALUES(`updatetime`);

-- ============================================
-- 5. 活动管理 (ID: 33-42)
-- ============================================
-- 活动管理目录
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `weigh`, `status`, `updatetime`, `createtime`) VALUES
(33, 0, 'menu_dir', '活动管理', 'activity', 'activity', 'el-icon-Present', 85, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 活动管理菜单
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `updatetime`, `createtime`) VALUES
(34, 33, 'menu', '活动管理', 'activity/index', 'activity/index', 'el-icon-Present', 'tab', '/src/views/merchant/activity/index/index.vue', 1, 99, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 活动管理按钮权限
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `status`, `updatetime`, `createtime`) VALUES
(35, 34, 'button', '查看', 'activity/index/index', '1', @nowTime, @nowTime),
(36, 34, 'button', '添加', 'activity/index/add', '1', @nowTime, @nowTime),
(37, 34, 'button', '编辑', 'activity/index/edit', '1', @nowTime, @nowTime),
(38, 34, 'button', '删除', 'activity/index/del', '1', @nowTime, @nowTime),
(39, 34, 'button', '快速排序', 'activity/index/sortable', '1', @nowTime, @nowTime),
(42, 34, 'button', '参与人员', 'activity/index/getRegistrationList', '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `type`=VALUES(`type`), `title`=VALUES(`title`), `status`=VALUES(`status`), `updatetime`=VALUES(`updatetime`);

-- ============================================
-- 6. 提现管理 (ID: 50-60)
-- ============================================
-- 提现管理目录
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `weigh`, `status`, `updatetime`, `createtime`) VALUES
(50, 0, 'menu_dir', '提现管理', 'withdraw', 'withdraw', 'el-icon-Money', 80, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 提现列表菜单
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `updatetime`, `createtime`) VALUES
(51, 50, 'menu', '提现列表', 'withdraw/index', 'withdraw/index', 'el-icon-List', 'tab', '/src/views/merchant/withdraw/index.vue', 1, 99, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 提现列表按钮权限
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `status`, `updatetime`, `createtime`) VALUES
(52, 51, 'button', '查看', 'withdraw/index/index', '1', @nowTime, @nowTime),
(53, 51, 'button', '申请提现', 'withdraw/index/apply', '1', @nowTime, @nowTime),
(59, 51, 'button', '获取可提现金额', 'withdraw/index/getAvailableAmount', '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `type`=VALUES(`type`), `title`=VALUES(`title`), `status`=VALUES(`status`), `updatetime`=VALUES(`updatetime`);

-- 收款账户管理菜单
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `updatetime`, `createtime`) VALUES
(54, 50, 'menu', '收款账户管理', 'paymentAccount/index', 'paymentAccount/index', 'el-icon-Wallet', 'tab', '/src/views/merchant/paymentAccount/index.vue', 1, 98, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 收款账户管理按钮权限
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `status`, `updatetime`, `createtime`) VALUES
(55, 54, 'button', '查看', 'paymentAccount/index/index', '1', @nowTime, @nowTime),
(56, 54, 'button', '添加', 'paymentAccount/index/add', '1', @nowTime, @nowTime),
(57, 54, 'button', '编辑', 'paymentAccount/index/edit', '1', @nowTime, @nowTime),
(58, 54, 'button', '删除', 'paymentAccount/index/del', '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `type`=VALUES(`type`), `title`=VALUES(`title`), `status`=VALUES(`status`), `updatetime`=VALUES(`updatetime`);

-- ============================================
-- 7. 订单管理 (ID: 62-66)
-- ============================================
-- 订单管理目录
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `weigh`, `status`, `updatetime`, `createtime`) VALUES
(62, 0, 'menu_dir', '订单管理', 'order', 'order', 'el-icon-ShoppingBag', 75, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 售后订单管理菜单
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `updatetime`, `createtime`) VALUES
(63, 62, 'menu', '售后订单', 'order/afterSale', 'order/afterSale', 'el-icon-Service', 'tab', '/src/views/merchant/order/afterSale/index.vue', 1, 99, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 售后订单管理按钮权限
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `status`, `updatetime`, `createtime`) VALUES
(64, 63, 'button', '查看', 'order/afterSale/index', '1', @nowTime, @nowTime),
(65, 63, 'button', '处理', 'order/afterSale/process', '1', @nowTime, @nowTime),
(72, 63, 'button', '上诉平台客服', 'order/afterSale/appealToPlatform', '1', @nowTime, @nowTime),
(105, 63, 'button', '售后详情', 'order/afterSale/detail', '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `type`=VALUES(`type`), `title`=VALUES(`title`), `status`=VALUES(`status`), `updatetime`=VALUES(`updatetime`);

-- 订单管理菜单
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `updatetime`, `createtime`) VALUES
(66, 62, 'menu', '订单管理', 'order/order', 'order/order', 'el-icon-ShoppingBag', 'tab', '/src/views/merchant/order/order/index.vue', 1, 98, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 订单管理按钮权限
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `status`, `updatetime`, `createtime`) VALUES
(67, 66, 'button', '查看', 'order/order/index', '1', @nowTime, @nowTime),
(68, 66, 'button', '编辑', 'order/order/edit', '1', @nowTime, @nowTime),
(69, 66, 'button', '删除', 'order/order/del', '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `type`=VALUES(`type`), `title`=VALUES(`title`), `status`=VALUES(`status`), `updatetime`=VALUES(`updatetime`);

-- 玩法专区订单操作按钮权限
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `status`, `updatetime`, `createtime`) VALUES
(75, 66, 'button', '接单(玩法专区)', 'order/order/acceptZone', '1', @nowTime, @nowTime),
(76, 66, 'button', '开始服务(玩法专区)', 'order/order/startZoneService', '1', @nowTime, @nowTime),
(77, 66, 'button', '结束并分成(玩法专区)', 'order/order/finishZoneWithParticipants', '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `type`=VALUES(`type`), `title`=VALUES(`title`), `status`=VALUES(`status`), `updatetime`=VALUES(`updatetime`);
-- 评价管理菜单（商家端订单管理）
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `updatetime`, `createtime`) VALUES
(70, 62, 'menu', '评价管理', 'order/review', 'order/review', 'el-icon-Star', 'tab', '/src/views/merchant/order/review/index.vue', 1, 97, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 评价管理按钮权限（商家端）
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `status`, `updatetime`, `createtime`) VALUES
(71, 70, 'button', '查看', 'order/review/index', '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `type`=VALUES(`type`), `title`=VALUES(`title`), `status`=VALUES(`status`), `updatetime`=VALUES(`updatetime`);
-- ============================================
-- 8. 客服管理 (ID: 60-61)
-- ============================================
-- 客服管理菜单
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `weigh`, `status`, `updatetime`, `createtime`) VALUES
(60, 0, 'menu_dir', '客服管理', 'customerService', 'customerService', 'el-icon-ChatLineRound',90, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 客服管理按钮权限

-- 客服快捷回复管理菜单（商家端）
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `updatetime`, `createtime`) VALUES
(61, 60, 'menu', '客服中心', 'customerService/index', 'customerService/index', 'el-icon-ChatDotRound', 'tab', '/src/views/merchant/customerService/index.vue', 1, 89, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;  
-- INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `status`, `updatetime`, `createtime`) VALUES
-- (61, 60, 'button', '查看', 'customerService/index/index', '1', @nowTime, @nowTime)
-- ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `type`=VALUES(`type`), `title`=VALUES(`title`), `status`=VALUES(`status`), `updatetime`=VALUES(`updatetime`);

-- 资金明细菜单
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `updatetime`, `createtime`) VALUES
(80, 22, 'menu', '资金明细', 'moneyLog', 'moneyLog', 'fa fa-money', 'tab', '/src/views/merchant/moneyLog/index.vue', 1, 95, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 资金明细按钮权限
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `status`, `updatetime`, `createtime`) VALUES
(81, 80, 'button', '查看', 'moneyLog/index', '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `type`=VALUES(`type`), `title`=VALUES(`title`), `status`=VALUES(`status`), `updatetime`=VALUES(`updatetime`);

-- 常规管理目录
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `weigh`, `status`, `updatetime`, `createtime`) VALUES
(90, 0, 'menu_dir', '常规管理', 'routine', 'routine', 'fa fa-cogs', 50, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 个人资料菜单
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `updatetime`, `createtime`) VALUES
(91, 90, 'menu', '个人资料', 'routine/adminInfo', 'routine/adminInfo', 'fa fa-user', 'tab', '/src/views/merchant/routine/adminInfo/index.vue', 1, 99, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 个人资料按钮权限
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `status`, `updatetime`, `createtime`) VALUES
(92, 91, 'button', '查看', 'routine/adminInfo/index', '1', @nowTime, @nowTime),
(93, 91, 'button', '编辑', 'routine/adminInfo/edit', '1', @nowTime, @nowTime),
(94, 91, 'button', '日志', 'routine/adminInfo/log', '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `type`=VALUES(`type`), `title`=VALUES(`title`), `status`=VALUES(`status`), `updatetime`=VALUES(`updatetime`);

-- 订单导出按钮权限
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `status`, `updatetime`, `createtime`) VALUES
(95, 66, 'button', '导出', 'order/order/export', '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `type`=VALUES(`type`), `title`=VALUES(`title`), `status`=VALUES(`status`), `updatetime`=VALUES(`updatetime`);


-- 客服快捷回复管理菜单（商家端）
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `updatetime`, `createtime`) VALUES
(96, 60, 'menu', '快捷回复管理', 'customerService/quickReply', 'customerService/quickReply', 'el-icon-ChatDotRound', 'tab', '/src/views/merchant/customerService/quickReply.vue', 1, 89, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- -- 客服快捷回复管理按钮权限（商家端）
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `status`, `updatetime`, `createtime`) VALUES
(97, 96, 'button', '查看', 'customerService/quickReply/index', '1', @nowTime, @nowTime),
(98, 96, 'button', '添加', 'customerService/quickReply/add', '1', @nowTime, @nowTime),
(99, 96, 'button', '编辑', 'customerService/quickReply/edit', '1', @nowTime, @nowTime),
(100, 96, 'button', '删除', 'customerService/quickReply/del', '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `type`=VALUES(`type`), `title`=VALUES(`title`), `status`=VALUES(`status`), `updatetime`=VALUES(`updatetime`);

-- 接收商家端订单WS通知(与后台铃铛联动,分配权限后生效)
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `status`, `updatetime`, `createtime`) VALUES
(101, 102, 'button', '接收订单消息通知', 'dashboard/receiveOrderNotify', '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `type`=VALUES(`type`), `title`=VALUES(`title`), `status`=VALUES(`status`), `updatetime`=VALUES(`updatetime`);

-- 系统消息目录(与平台端「系统消息」并列,独立顶级菜单;名称 systemMessage 避免与常规管理 routine 冲突)
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `weigh`, `status`, `updatetime`, `createtime`) VALUES
(104, 0, 'menu_dir', '系统消息', 'systemMessage', 'systemMessage', 'el-icon-Bell', 51, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 消息历史（商家端,挂在系统消息下）
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `updatetime`, `createtime`) VALUES
(102, 104, 'menu', '消息历史', 'routine/backendNotifyHistory', 'routine/backendNotifyHistory', 'el-icon-Message', 'tab', '/src/views/merchant/routine/backendNotifyHistory/index.vue', 1, 92, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `status`, `updatetime`, `createtime`) VALUES
(103, 102, 'button', '查看', 'routine/backendNotifyHistory/index', '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `type`=VALUES(`type`), `title`=VALUES(`title`), `status`=VALUES(`status`), `updatetime`=VALUES(`updatetime`);

-- 升级:若消息历史仍挂在常规管理(90)下,改挂到系统消息(104)
UPDATE `ba_site_merchant_rule` SET `pid` = 104 WHERE `id` = 102 AND `pid` = 90;
