 
 
	import permision from '@/wa-permission/permission';
 
/**
 * 获取手机摄像头和图册权限
 * */
const cameraAuthority = () => {
	return new Promise(async (rel, rej) => {
		var platform =  uni.getSystemInfoSync().platform || 'android';
		if (platform == 'ios') {
			let camera = permision.judgeIosPermission("camera");//判断ios是否给予摄像头权限
			//ios相册没权限，系统会自动弹出授权框
			//let photoLibrary = permision.judgeIosPermission("photoLibrary");//判断ios是否给予相册权限
			if (camera) {
				rel();
			} else {
				rej('需要开启相机使用权限');
			}
		} else {
			// console.log('安卓')
			let camera = await permision.requestAndroidPermission("android.permission.CAMERA");//判断安卓是否给予摄像头权限
			let photoLibrary = await permision.requestAndroidPermission("android.permission.READ_EXTERNAL_STORAGE");//判断安卓是否给予相册权限
			console.log('安卓',camera,photoLibrary)
			// if (camera == 0 || photoLibrary == 0) {
			// 	rej('请同时开启相机和相册的使用权限');
			// } else if (camera == -1 || photoLibrary == -1) {
			// 	//永久拒绝
			// 	rej(false)
			// } else {
			// 	rel();
			// }
		}
	})
}
 
/**
 * 限安卓
 * 获取拨打电话权限
 * */
const cellPhoneAuthority = () => {
	return new Promise(async (rel, rej) => {
		let adress = await permision.requestAndroidPermission("android.permission.CALL_PHONE");//拨打电话权限
		if (adress == 0) {
			rej('请开启拨打电话权限');
		} else if (adress == -1) {
			//永久拒绝
			rej(false)
		} else {
			rel();
		}
	})
}
 
/**
 * 跳转到手机开启权限的界面
 * */
const permissionSetting = () => {
	permision.gotoAppPermissionSetting();
}
 
export {
	cameraAuthority,
	permissionSetting,
	adressAuthority,
	adressOpen,
	cellPhoneAuthority
}