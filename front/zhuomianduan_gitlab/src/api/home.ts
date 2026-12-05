import request from '@/utils/request'

// ===================== 仪表盘相关接口 =====================

/** 获取配置信息 */
export const get_config = (data?: any) => request.get('/api/dashboard/getConfig', data)
/** 获取任务看板数据 */
export const get_task_board = (data?: any) => request.get('/api/dashboard/taskBoard', data)
/** 获取定时信息数据 */
export const get_timing_info = (data?: any) => request.get('/api/dashboard/timingData', data)
/** 获取通知信息 */
export const get_notice_info = (data?: any) => request.get('/api/dashboard/noticeInfo', data)
/** 获取摄像头列表 */
export const get_camera_list = (data?: any) => request.get('/api/dashboard/cameraList', data)
/** 验证密码 */
export const set_verifyPassword = (data?: any) => request.post('/api/dashboard/verifyPassword', data)

// ===================== 首页/基础数据相关接口 =====================

/** 获取轮播图列表 */
export const get_banner_list = (data?: any) => request.get('/api/banner/getList', data)
/** 获取轮播图详情 */
export const get_banner_detail = (data?: { id?: string | number }) =>
  request.get('/api/banner/getDetail', data)

// ===================== 通用工具相关接口 =====================

/** 敏感词过滤 */
export const filter_sensitive_word = (data?: any) => request.post('/api/sensitiveWord/filter', data)
