import { request } from "@/utils/request.js";
/**
 * 此文件，仅限于，存放登录接口，用户接口，角色接口，登出接口等，用户相关接口
 * request方法参数
 * @param (请求地址, 请求方法, 请求参数)
 */
class userApi {
	static mobileRegister(data) {
		return request(`/api/account/mobileRegister`, "post", data);
	}
	static mobileLoginByPassword(data) {
		return request(`/api/account/mobileLoginByPassword`, "post", data);
	}
	static mobileLoginByCode(data) {
		return request(`/api/account/mobileLoginByCode`, "post", data);
	}
	static mobileLoginByOneClick(data) {
		return request(`/api/account/mobileLoginByOneClick`, "post", data);
	}
	static retrievePassword(data) {
		return request(`/api/account/retrievePassword`, "post", data);
	}
	static changePassword(data) {
		return request(`/api/account/changePassword`, "post", data);
	}
	// 设置交易密码
	static setTransactionPassword(data) {
		return request(`/api/income/setTradePassword`, "post", data);
	}
	// 修改交易密码
	static changeTransactionPassword(data) {
		return request(`/api/income/changeTradePassword`, "post", data);
	}
	// 验证交易密码
	static verifyTransactionPassword(data) {
		return request(`/api/income/verifyTradePassword`, "post", data);
	}
	static sendCode(data) {
		return request(`/api/sms/send`, "post", data);
	}
	static getProtocol(data) {
		return request(`/api/agreement/getDetail`, "get", data);
	}
	static refreshToken(data) {
		return request(`/api/account/refreshToken`, "post", data);
	}
	static getUser() {
		return request(`/api/account/getUserInfo`, "get");
	}
	// 获取用户vip信息
	static getUserVip() {
		return request(`/api/vip/getUserVip`, "get");
	}
	static logout(data) {
		return request(`/api/account/logout`, "post", data);
	}
	static cancelAccount(data) {
		return request(`/api/account/cancelAccount`, "post", data);
	}
	// 获取启动引导页
	static getSplashGuide(data) {
		return request(`/api/splashGuide/getSplash`, "get", data);
	}
	// 获取引导页详情
	static getGuideDetail(data) {
		return request(`/api/splashGuide/getGuide`, "get", data);
	}
	// 获取应用版本信息
	static getVersion(data) {
		return request(`/api/appVersion/getStoreControlVersions`, "get", data);
	}
	// 检查更新
	static checkUpdate(data) {
		return request(`/api/appVersion/checkUpdate`, "get", data);
	}
	
}
export default userApi;