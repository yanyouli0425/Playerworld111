-- ----------------------------
-- 扩展 ba_token.type 长度，从 varchar(15) → varchar(50)
-- 原因：俱乐部端 (merchant) 登录勾选「保持会话」会写入 type='merchant-refresh'（16字符），
-- 超出原 varchar(15) 限制，导致 SQLSTATE[22001] Data too long for column 'type'。
-- 同时为未来扩展（如 user-refresh、app 端等其它 token 类型）预留空间。
-- 影响：仅 token 表 type 列长度变更，无数据丢失风险。
-- ----------------------------
ALTER TABLE `ba_token`
    MODIFY COLUMN `type` VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '类型(如 user / admin / merchant 及对应 -refresh)';
