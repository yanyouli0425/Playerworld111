# 优惠券有效期改造 - APP适配说明

## 背景

优惠券有效期支持两种模式：

- 固定有效期：按模板 `valid_start_time` / `valid_end_time` 生效
- 自然日：按领取时间起算 `N` 天，于第 `N` 天 `23:59:59` 过期

后端已统一落地到用户券维度：

- `valid_start_time`：实际生效时间
- `expire_time`：实际过期时间

## 接口变化（兼容新增）

### 1) 我的优惠券列表 `GET /api/coupon/my_list`

新增返回字段：

- `valid_start_time`: 生效开始时间戳
- `is_not_started`: 是否未生效
- `valid_status`: `not_started | unused | used | expired`

新增查询状态：

- `status=not_started`（未生效）

说明：原字段保留不变，旧客户端不改也可用。

### 2) 结算可用券 `GET /api/team/getAvailableCoupons`

新增返回字段：

- `valid_start_time`
- `is_not_started`（当前接口默认 `false`）
- `valid_status`（当前接口默认 `unused`）

说明：该接口仅返回可用券，未生效券不会返回。

## APP建议改造点

1. 我的优惠券页增加“未生效”Tab或分组，使用 `status=not_started`。
2. 卡片展示“生效时间”文案（`valid_start_time`）。
3. 结算页保持现逻辑即可；若要提示即将可用券，可额外请求 `my_list?status=not_started`。
4. 使用券失败时，若提示“优惠券未到生效时间”，前端按业务文案提示用户稍后使用。

## 兼容性

- 旧APP：仍可按 `expire_time` 逻辑运行，但无法区分“未生效”与“可用”。
- 新APP：建议优先使用 `valid_status` 决定展示状态。
