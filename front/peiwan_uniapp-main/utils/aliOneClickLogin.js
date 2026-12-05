import {
	aLiSDKModuleKey,
	primaryColor
} from '@/config.js';
import {
	useLoginStore
} from '@/store/login.js';
import {
	toast
} from '@/uni_modules/uview-plus';

// 只有在 APP 端才引入原生插件
let aLiSDKModule = null;
// #ifdef APP-PLUS
aLiSDKModule = uni.requireNativePlugin('AliCloud-NirvanaPns');
// #endif

// 定义状态变量，避免重复点击
let isFetchingToken = false;

/**
 * 检查当前环境是否支持一键登录
 */
export function checkAliCloudEnv() {
	return new Promise((resolve, reject) => {
		if (!aLiSDKModule) {
			return reject(new Error('未找到阿里云一键登录插件'));
		}
		aLiSDKModule.checkEnvAvailable(2, (result) => {
			if (result.resultCode === '600000') {
				resolve(true);
			} else {
				reject(new Error(result.msg || '当前环境不支持一键登录'));
			}
		});
	});
}

/**
 * 初始化 SDK
 */
export function initAliSDK() {
	if (!aLiSDKModule) return;
	const platform = uni.getSystemInfoSync().platform;
	const sdkKey = platform === 'ios' ? aLiSDKModuleKey.ios : aLiSDKModuleKey.android;
	aLiSDKModule.setAuthSDKInfo(sdkKey);
}

/**
 * 预取号
 */
export function prefetchAliNumber() {
	if (!aLiSDKModule) return;
	aLiSDKModule.accelerateLoginPage(5000, (result) => {
		console.log('预取号结果：', result);
	});
}

/**
 * 获取一键登录的 UI 配置
 */
function getAliAuthConfig() {
	return {
		uiConfig: {
			setStatusBarStyle: "1",
			setNavHidden: "false",
			setPrivacyAlertIsNeedShow: true,
			setLogoHidden: "false",
			setSloganHidden: "false",
			setSwitchHidden: "false",
			setCheckboxHidden: "false",
			setNavUi: {
				bgColor: primaryColor,
				text: "免密登录",
				textColor: "#ffffff",
				textSize: "18",
				returnImgHidden: "false",
				suspendDisMissVC: true
			},
			setLogoUi: {
				imgPath: `/static/images/logo.png`,
				top: "60",
				width: "80",
				height: "80"
			},
			setSloganUi: {
				text: "Player World",
				textColor: "#333333",
				textSize: "18",
				top: "160"
			},
			setNumberUi: {
				textColor: "#333333",
				textSize: "24",
				top: "200"
			},
			setLoginBtnUi: {
				text: "本机号码一键登录",
				textColor: "#ffffff",
				textSize: "16",
				color: primaryColor,
				top: "260",
				height: "45"
			},
			setSwitchUi: {
				text: "其他登录方式",
				textColor: "#666666",
				textSize: "14",
				top: "330"
			},
			setCheckBoxUi: {
				defaultChecked: "false"
			},
			setAppPrivacyOne: {
				title: "《用户协议》",
				url: "https://pc.playerworld.com/index.php/api/agreement/user"
			},
			setAppPrivacyTwo: {
				title: "《隐私政策》",
				url: "https://pc.playerworld.com/index.php/api/agreement/privacy"
			},
			setPrivacyUi: {
				textColor: "#999999",
				protocolColor: primaryColor,
				textSize: "13",
				baseText: "我已阅读并同意",
				marginLR: "30",
				bottom: "80"
			},
			setWebNavUi: {
				bgColor: "#ffffff", //协议详情页的导航栏背景色
				textColor: "#ffffff", //协议详情页的导航栏标题颜色
				textSize: "10", //协议详情页的导航栏标题大小，注意后面不要加单位，默认单位为sp
				returnImgPath: "/static/close_black.png", //协议页面标题栏返回按钮图标路径
			},
			setPrivacyAlertUi: {
				needAutoLogin: true, //点击确认按钮后是否自动登录
				left: "0", //弹窗水平偏移量，注意后面不要加单位（Android默认为dp，iOS默认为pt）
				top: "0", //弹窗竖直偏移量，注意后面不要加单位（Android默认为dp，iOS默认为pt）
				radius: ["10", "10", "10", "10"], //四个圆角值,顺序为左上，左下，右下，右上，需要填充4个值，不足4个值则无效，如果值<=0则为直角 ，默认0
				width: "300", //弹窗宽度，注意后面不要加单位（Android默认为dp，iOS默认为pt）
				height: "150", //弹窗高度，注意后面不要加单位（Android默认为dp，iOS默认为pt）
				alpha: 1.0, //二次弹窗透明度范围0.3~1.0
				backgroundColor: "#ffffff", //二次弹窗背景色
			},
			setPrivacyAlertMaskUi: {
				needShow: true, //背景蒙层是否显示
				tapMaskClosed: true, //点击背景蒙层是否关闭弹窗
				color: "#000000", //蒙层颜色
				alpha: 0.3, // 蒙层透明度范围0.3~1.0
			},
			setPrivacyAlertCloseUi: {
				needShow: true, //关闭按钮是否显示 默认true
				left: 0, //ios专用，左边距，单位pt
				top: 0, //ios专用，上边距，单位pt
				width: "30", //关闭按钮宽度，注意后面不要加单位（Android默认为dp，iOS默认为pt）
				height: "30", //关闭按钮高度，注意后面不要加单位（Android默认为dp，iOS默认为pt） 
			},
			setPrivacyAlertConfirmUi: {
				text: "同意", //确认按钮文本
				color: primaryColor, //如果没有设置imgPath或activeImgPath，hightedImgPath，则该属性作为按钮的背景颜色
				textColor: "#ffffff", //确认按钮字体颜色
				hightedTextColor: "#333333", //确认按钮点击字体颜色
				textSize: "18", //确认按钮字体大小默认18dp，注意后面不要加单位（Android默认为dp，iOS默认为pt）      
				height:'35'
			},
		}
	};
}

/**
 * 唤起一键登录页面并处理回调
 */
export function openAliOneClickLogin() {
	return new Promise((resolve, reject) => {
		console.log('--- openAliOneClickLogin called ---');
		if (!aLiSDKModule) {
			console.log('aLiSDKModule not found');
			return reject(new Error('非APP环境不支持'));
		}

		console.log('isFetchingToken state:', isFetchingToken);
		if (isFetchingToken) {
			console.log('Currently fetching token, rejecting...');
			return reject(new Error('正在拉起一键登录，请稍后再试'));
		}

		isFetchingToken = true;
		const config = getAliAuthConfig();
		console.log('UI config generated', config);

		uni.showLoading({
			title: '加载中'
		});

		try {
			console.log('Executing aLiSDKModule.getLoginToken...');

			aLiSDKModule.getLoginToken(
				5000,
				config,
				(result) => {
					console.log('getLoginToken result triggers:', result);
					// 根据回调 code 处理
					const code = result.code || result.resultCode;
					if (code === '600001') {
						// 唤起授权页成功
						uni.hideLoading();
					} else if (code === '600000') {
						// 获取 token 成功
						const token = result.token;
						uni.showLoading({
							title: '登录中'
						});
						const loginStore = useLoginStore();
						loginStore.loginByOneClick({
							access_token: token
						}).then(() => {
							try {
								aLiSDKModule.quitLoginPage();
							} catch (e) {}
							isFetchingToken = false;
							uni.hideLoading();
							resolve(true);
						}).catch(err => {
							isFetchingToken = false;
							uni.hideLoading();
							try {
								aLiSDKModule.quitLoginPage();
							} catch (e) {}
							reject(err);
						});
					} else if (code === '700000' || code === '700010' || code === '700011') {
						// 点击返回，用户取消免密登录
						try {
							aLiSDKModule.quitLoginPage();
						} catch (e) {}
						isFetchingToken = false;
						uni.hideLoading();
						reject(new Error('用户取消一键登录'));
					} else if (code === '700001') {
						// 点击切换按钮，用户取消免密登录去其他登录方式
						try {
							aLiSDKModule.quitLoginPage();
						} catch (e) {}
						isFetchingToken = false;
						uni.hideLoading();
						reject(new Error('切换登录方式'));
					} else if (code === '700002') {
						// 点击登录按钮
					} else if (code === '700003') {
						// 点击协议
					} else if (code === '700004') {
						// 点击一键登录，但是协议没有勾选
						// toast('请勾选并同意协议');
					} else if (code === '600002') {
						// 唤起失败
						try {
							aLiSDKModule.quitLoginPage();
						} catch (e) {}
						isFetchingToken = false;
						uni.hideLoading();
						reject(new Error(result.msg || '一键登录拉起失败'));
					} else {
						// 其他错误码
						isFetchingToken = false;
						uni.hideLoading();
						try {
							aLiSDKModule.quitLoginPage();
						} catch (e) {}
						reject(new Error(result.msg || '一键登录失败'));
					}
				},
				(clickResult) => {
					// 自定义控件点击回调
					console.log('clickResult', clickResult);
					const code = clickResult.code || clickResult.resultCode;
					if (code === '700002' && clickResult.result && !clickResult.result.isChecked) {
						toast('请勾选并同意协议');
					} else if (code === '700000' || code === '700001') {
						// Sometimes cancel/switch events come here
						try {
							aLiSDKModule.quitLoginPage();
						} catch (e) {}
						isFetchingToken = false;
						uni.hideLoading();
						reject(new Error(code === '700000' ? '用户取消一键登录' : '切换登录方式'));
					}
				}
			);

			console.log('aLiSDKModule.getLoginToken executed (synchronous part done)');

			// 增加一个看门狗，防止 getLoginToken 彻底不回调导致死锁
			setTimeout(() => {
				if (isFetchingToken) {
					console.log('Watchdog timeout: getLoginToken seems to be hanging');
					isFetchingToken = false;
					uni.hideLoading();
					try {
						aLiSDKModule.quitLoginPage();
					} catch (e) {}
					reject(new Error('拉起一键登录超时，请重试'));
				}
			}, 8000);

		} catch (e) {
			console.log('getLoginToken execution exception:', e);
			isFetchingToken = false;
			uni.hideLoading();
			reject(new Error('拉起一键登录出现异常'));
		}
	});
}