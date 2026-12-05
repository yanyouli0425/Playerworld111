import { toast } from "./common.js"
import { useModalStore } from '@/store/modal'

// 处理业务错误
const handleBusinessError = (response) => {
	const errorMap = {
		110002: '登录过期，请重新登录',
		110003: '账号在其他设备登录',
		110004: '认证信息无效',
		DEFAULT: response.msg || response.info || '请求处理失败'
	}

	const errorMessage = errorMap[response.code || response.status] || errorMap.DEFAULT

	// 统一跳转登录页处理
	if ([110002, 110003, 110004, 409, 401, 303].includes(response.code || response.status)) {
		setTimeout(() => {
			const modalStore = useModalStore()
			modalStore.isOpen()
		}, 500)
	}
	toast(errorMessage, true)
	const err = new Error(`${errorMessage}`)
	err.bizCode = response.code ?? response.status
	err.bizMsg = response.msg || response.info || errorMessage
	err.bizResponse = response
	throw err
}

// 处理系统错误
const handleSystemError = (error) => {
	const errorMessages = {
		NETWORK_ERROR: '网络连接异常',
		TIMEOUT_ERROR: '请求超时',
		"uploadFile:fail": '网络连接异常',
	}

	const message = errorMessages[error.message || error.errMsg] || error.message

	toast(message)

	throw error
}
export {
	handleBusinessError,
	handleSystemError,
}