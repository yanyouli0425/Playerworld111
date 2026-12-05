import request from '@/utils/request'

// ===================== 俱乐部相关接口 =====================

/** 获取俱乐部列表 */
export const get_club_list = (data?: any) => request.get('/api/accompanyClub/getClubList', data)
/** 获取俱乐部详情 */
export const get_club_detail = (data?: any) => request.get('/api/club/getClubDetail', data)
/** 获取俱乐部活动列表 */
export const get_club_activity_list = (data?: any) => request.get('/api/club/getClubActivityList', data)
/** 获取俱乐部玩法专区列表 */
export const get_club_game_zone_list = (data?: any) => request.get('/api/club/getClubGameZoneList', data)
/** 获取俱乐部店铺陪玩列表 */
export const get_club_game_card_list = (data?: any) => request.get('/api/club/getClubGameCardList', data)
/** 俱乐部常见问题卡片列表 */
export const get_club_qa_card_list = (data?: any) => request.get('/api/club/qaCardList', data)
/** 获取我的俱乐部状态 */
export const get_my_club_status = (data?: any) => request.get('/api/accompanyClub/getMyClubStatus', data)
/** 申请加入俱乐部 */
export const apply_accompany_club = (data?: any) => request.post('/api/accompanyClub/apply', data)
/** 申请退出俱乐部 */
export const leave_accompany_club = (data?: any) => request.post('/api/accompanyClub/leave', data)
