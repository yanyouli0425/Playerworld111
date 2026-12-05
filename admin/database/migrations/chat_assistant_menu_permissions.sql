-- 俱乐部聊天 QA 助手：管理端 + 商家端菜单与按钮权限
-- 依赖：客服管理目录 customerService 已存在（ba_admin_rule.id=2500, ba_site_merchant_rule.id=60）

SET @nowTime = UNIX_TIMESTAMP();

-- ========== 管理端 ba_admin_rule ==========
INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `update_time`, `create_time`) VALUES
(2780, 2257, 'menu', '俱乐部问答卡片', 'customerService/chatAssistant', 'customerService/chatAssistant', 'el-icon-QuestionFilled', 'tab', '/src/views/backend/customerService/chatAssistant/index.vue', 1, 88, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

INSERT INTO `ba_admin_rule` (`id`, `pid`, `type`, `title`, `name`, `update_time`, `create_time`) VALUES
(2781, 2780, 'button', '查看', 'customerService/chatAssistant/index', @nowTime, @nowTime),
(2782, 2780, 'button', '添加', 'customerService/chatAssistant/add', @nowTime, @nowTime),
(2783, 2780, 'button', '编辑', 'customerService/chatAssistant/edit', @nowTime, @nowTime),
(2784, 2780, 'button', '删除', 'customerService/chatAssistant/del', @nowTime, @nowTime),
(2785, 2780, 'button', '审核', 'customerService/chatAssistant/audit', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

-- ========== 商家端 ba_site_merchant_rule ==========
INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `path`, `icon`, `menu_type`, `component`, `keepalive`, `weigh`, `status`, `updatetime`, `createtime`) VALUES
(120, 60, 'menu', '问答卡片', 'customerService/chatAssistant', 'customerService/chatAssistant', 'el-icon-QuestionFilled', 'tab', '/src/views/merchant/customerService/chatAssistant.vue', 1, 88, '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `id`=`id`;

INSERT INTO `ba_site_merchant_rule` (`id`, `pid`, `type`, `title`, `name`, `status`, `updatetime`, `createtime`) VALUES
(121, 120, 'button', '查看', 'customerService/chatAssistant/index', '1', @nowTime, @nowTime),
(122, 120, 'button', '添加', 'customerService/chatAssistant/add', '1', @nowTime, @nowTime),
(123, 120, 'button', '编辑', 'customerService/chatAssistant/edit', '1', @nowTime, @nowTime),
(124, 120, 'button', '删除', 'customerService/chatAssistant/del', '1', @nowTime, @nowTime)
ON DUPLICATE KEY UPDATE `pid`=VALUES(`pid`), `type`=VALUES(`type`), `title`=VALUES(`title`), `status`=VALUES(`status`), `updatetime`=VALUES(`updatetime`);
