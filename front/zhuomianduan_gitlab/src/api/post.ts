import request from '@/utils/request'

// ===================== 动态/帖子相关接口 =====================

/** 获取帖子/动态列表 */
export const get_post_list = (data?: any) => request.post('/api/post/getList', data)
/** 获取帖子详情 */
export const get_post_detail = (data?: any) => request.get('/api/post/getDetail', data)
/** 获取评论列表 */
export const get_comment_list = (data?: any) => request.get('/api/post/getCommentList', data)
/** 发表评论 */
export const post_comment = (data?: any) => request.post('/api/post/comment', data)
/** 获取用户的帖子列表 */
export const get_user_posts = (data?: any) => request.get('/api/post/getUserPosts', data)
/** 我赞过的帖子 */
export const get_my_liked_post_list = (data?: any) => request.get('/api/post/getMyLikedPostList', data)
/** 我收藏的帖子 */
export const get_my_collected_post_list = (data?: any) => request.get('/api/post/getMyCollectedPostList', data)
/** 点赞帖子 */
export const post_like = (data?: any) => request.post('/api/post/like', data)
/** 收藏帖子 */
export const post_collect = (data?: any) => request.post('/api/post/collect', data)
/** 获取帖子标签列表 */
export const get_post_tag_list = (data?: any) => request.get('/api/post/getTagList', data)
/** 添加自定义标签 */
export const add_post_tag = (data?: any) => request.post('/api/post/addTag', data)
/** 发布帖子/动态 */
export type PublishPostParams = {
  title: string
  content?: string
  media_type: 'image' | 'video'
  images?: string[]
  video?: string
  video_cover?: string
  tag_ids?: Array<string | number>
}
export const publish_post = (data?: PublishPostParams) => request.post('/api/post/publish', data)
/** 删除我的帖子/动态 */
export const delete_my_post = (data?: { post_id?: string | number }) =>
  request.post('/api/post/deleteMyPost', data)
/** 广告详情（与 App `getAdDetail` 对齐） */
export const get_ad_detail = (data?: { id?: string | number }) => request.get('/api/ad/getDetail', data)
/** 关注/取消关注用户 */
export const follow_user = (data?: any) => request.post('/api/user/follow', data)
