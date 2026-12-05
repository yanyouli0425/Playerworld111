type FollowItem = Record<string, unknown>

/** 粉丝列表：是否互相关注（后端字段 is_mutual_following） */
export const isMutualFollowing = (item: FollowItem = {}) => {
  const v = item.is_mutual_following
  return v === 1 || v === true || v === '1'
}

export type FollowTab = 'following' | 'fans'

/**
 * 关注列表按钮文案
 * - 关注 tab：固定「已关注」
 * - 粉丝 tab：is_mutual_following=true → 互相关注，false → 回关
 */
export const getFollowBtnText = (item: FollowItem, tab: FollowTab) => {
  if (tab === 'following') return '已关注'
  return isMutualFollowing(item) ? '互相关注' : '回关'
}

/** 粉丝列表「回关」为主按钮样式 */
export const isPrimaryFollowAction = (item: FollowItem, tab: FollowTab) => {
  return tab === 'fans' && getFollowBtnText(item, tab) === '回关'
}
