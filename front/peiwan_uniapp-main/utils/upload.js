// 处理上传文件 js
import { baseURL, uploadURL, tokenKey } from '@/config'
import { handleBusinessError, handleSystemError } from "./status.js"
import { useLoginStore } from '../store/login.js'
import { useModalStore } from '@/store/modal'
import { ensurePermission } from "@/utils/permission";
// 选择图片上传
const chooseImage = async (options = {}) => {
	return new Promise(async (resolve) => {
		// #ifdef APP-PLUS
		const ok = await ensurePermission("CAMERA_ALBUM");
		if (!ok) {
			resolve(false)
			return;
		}
		// #endif
		// #ifndef MP-WEIXIN
		uni.chooseImage({
			count: 1, // 仅限1个，若需多个，请使用上传组件
			sizeType: ['compressed'], //可以指定是原图还是压缩图，默认二者都有
			sourceType: ['album'], //从相册选择,或者使用相机
			...options,
			success: async (chooseImageRes) => {
				const tempFilePaths = chooseImageRes.tempFilePaths;
				const res = await uploadFilePromise(tempFilePaths[0])
				resolve(res)
			},
		})
		// #endif
		// #ifdef MP-WEIXIN
		wx.chooseMedia({
			count: 1, // 仅限1个，若需多个，请使用上传组件
			mediaType: ['image'], //可以指定是原图还是压缩图，默认二者都有
			sourceType: ['album'], //从相册选择,或者使用相机
			sizeType: ['compressed'],
			maxDuration: 60,
			...options,
			success: async (chooseImageRes) => {
				const tempFilePaths = chooseImageRes.tempFiles;
				const res = await uploadFilePromise(tempFilePaths[0] && tempFilePaths[0]
					.tempFilePath)
				resolve(res)
			},
		})
		// #endif
	})
}
// 上传文件
const uploadFilePromise = (file) => {
	// 无token 打开需要登录弹窗
	return new Promise((resolve, reject) => {
		const loginStore = useLoginStore()
		if (!loginStore.isLogin) {
			const modalStore = useModalStore()
			// 检查是否已经显示了授权弹窗
			if (!modalStore.status) {
				modalStore.isOpen()
			}
			throw new Error("请先登录")
		}
		let headers = {}
		headers[tokenKey] = loginStore.token
		// #ifdef APP-PLUS
		const systemInfo = uni.getSystemInfoSync();
		// ios 不加，上传会失败
		if (systemInfo.platform === 'ios' && systemInfo.uniPlatform !== 'web') headers["content-type"] =
			'multipart/form-data'
		// #endif
		let a = uni.uploadFile({
			url: `${baseURL}${uploadURL}`,
			filePath: file,
			name: 'file',
			formData: {driver:'alioss'},
			header: headers,
			success: (uploadFileRes) => {
				const info = JSON.parse(uploadFileRes.data);
				if (info.status == 1 || info.code == 1) {
					resolve(info.data.file)
				} else {
					reject(info)
					handleBusinessError(info)
				}
			},
			fail: (error) => {
				console.log('上传文件失败', error)
				reject(false)
				handleSystemError(error)
			},
		})
	})
}
export {
	chooseImage, // 选择图片上传
	uploadFilePromise, // 上传文件接口
}
