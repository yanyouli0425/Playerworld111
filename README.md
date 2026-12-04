# team-collab

公开协作仓库，与同事协同工作的项目起点。

## 快速开始

```bash
git clone https://github.com/yanyouli0425/team-collab.git
cd team-collab
```

## 分支规范

- `main` — 主分支，保持稳定可发布状态
- 功能分支建议使用 `feature/<topic>` 命名
- 修 bug 建议使用 `fix/<topic>` 命名
- 合并请走 Pull Request，并请求至少一位同事 Review

## 协作流程

1. 从 `main` 创建新分支
2. 提交变更并推送到远程
3. 发起 Pull Request，标题/描述写清楚改了什么、为什么改
4. 同事 Review 通过后合并回 `main`
5. 删除已合并的功能分支
