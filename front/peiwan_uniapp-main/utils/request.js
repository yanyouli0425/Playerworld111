import { baseURL, tokenKey } from '@/config.js'

import { useLoginStore } from '@/store/login';
import { handleBusinessError, handleSystemError } from "./status.js"
import  storage  from "@/utils/storage.js";
// 平台特性配置
const PLATFORM_CONFIG = {
	// 小程序系列
	MP: {
		WEIXIN: { headerKey: 'Form-type', headerVal: 'routine' },
		TOUTIAO: { headerKey: 'X-Client-Type', headerVal: 'douyin' }
	},
	// APP系列
	APP: { headerKey: 'Form-type', headerVal: 'app' },
	// H5系列
	H5: {
		WEIXIN: { headerKey: 'X-Client-Type', headerVal: 'wechat-h5' },
		DEFAULT: { headerKey: 'X-Client-Type', headerVal: 'web' }
	}
}
// 获取token的改进方法
const getToken = () => {
	// Pinia 中获取
	try {
		const loginStore = useLoginStore()
		if (loginStore && loginStore.token) return loginStore.token
	} catch (e) {
		// 可能 Pinia 尚未初始化
	}

	// 尝试从本地存储获取
	let token = "";
	try {
		token = storage.get('token');
	} catch (e) {
		console.warn('获取本地token失败', e);
	}

	return token || '';
}
// 生成平台特定请求头
const generatePlatformHeaders = () => {
	const headers = {'Content-Type': 'application/json'}
	headers[tokenKey] = getToken()

	// 平台检测
	/*#ifdef MP-WEIXIN*/
	headers[PLATFORM_CONFIG.MP.WEIXIN.headerKey] = PLATFORM_CONFIG.MP.WEIXIN.headerVal
	/*#endif*/

	/*#ifdef MP-TOUTIAO*/
	headers[PLATFORM_CONFIG.MP.TOUTIAO.headerKey] = PLATFORM_CONFIG.MP.TOUTIAO.headerVal
	/*#endif*/

	/*#ifdef APP-PLUS*/
	headers[PLATFORM_CONFIG.APP.headerKey] = PLATFORM_CONFIG.APP.headerVal
	/*#endif*/

	// H5环境细分
	/*#ifdef H5*/
	const ua = navigator.userAgent.toLowerCase()
	if (ua.match(/micromessenger/i)) {
		headers[PLATFORM_CONFIG.H5.WEIXIN.headerKey] = PLATFORM_CONFIG.H5.WEIXIN.headerVal
	} else {
		headers[PLATFORM_CONFIG.H5.DEFAULT.headerKey] = PLATFORM_CONFIG.H5.DEFAULT.headerVal
	}
	/*#endif*/

	return headers
}

// 核心请求方法
export const request = async (url, method, data, header = {}) => {
	try {
		// 参数合并
		const mergedOptions = {
			url: `${baseURL}${url}`,
			method: (method || 'GET').toUpperCase(),
			header: {
				...generatePlatformHeaders(),
				...header
			},
			data: data || {},
			timeout: 15000, // 统一超时时间
		}

		// 小程序参数处理
		// #ifdef MP
		mergedOptions.data = {
			...mergedOptions.data,
		}
		// #endif

		let res
		try {
			res = await uni.request(mergedOptions)
		} catch (e) {
			throw new Error('当前网络不佳')
		}

		// 平台差异数据处理
		let responseData = res.data
		// 业务状态码处理
		if (responseData.code !== 1) {
			return handleBusinessError(responseData)
		}
		return responseData
	} catch (error) {
		return handleSystemError(error)
	}
}

/** 不弹出 toast 的请求（用于支付成功后静默关闭扣单等） */
export const requestSilent = async (url, method, data, header = {}) => {
	try {
		const mergedOptions = {
			url: `${baseURL}${url}`,
			method: (method || 'GET').toUpperCase(),
			header: {
				...generatePlatformHeaders(),
				...header
			},
			data: data || {},
			timeout: 15000,
		}
		// #ifdef MP
		mergedOptions.data = { ...mergedOptions.data }
		// #endif
		const res = await uni.request(mergedOptions)
		return res.data
	} catch {
		return null
	}
}