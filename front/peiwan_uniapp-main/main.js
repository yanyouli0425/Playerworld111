import {
	createSSRApp
} from 'vue'
import {
	imageURL
} from '@/config.js'
import * as Pinia from 'pinia';
import App from './App'
import uviewPlus, {
	setConfig
} from '@/uni_modules/uview-plus'
import reqApi from '@/api/api';
import routeGuard from '@/route/routeGuard'
import globalMixin from '@/utils/mixins.js'
import GoEasy from 'goeasy'
const goEasy = GoEasy.getInstance({
	host: 'hangzhou.goeasy.io', //应用所在的区域地址: 【hangzhou.goeasy.io |singapore.goeasy.io】
	appkey: 'BC-c9766d1ce63849b9817edbc7a0c3a195', // common key,
	modules: ['im'],
	// true表示支持通知栏提醒，false则表示不需要通知栏提醒
	allowNotification: true //仅有效于app,小程序和H5将会被自动忽略
});

setConfig({
	config: {
		unit: 'rpx'
	},
})
export function createApp() {
	const app = createSSRApp(App)
	const pinia = Pinia.createPinia()
	app.use(pinia)
	app.use(uviewPlus)
	app.mixin(globalMixin)
	// 路由守卫
	routeGuard.install(app)
	// 接口 $api
	uni.$api = reqApi;
	uni.$imageURL = imageURL;
	uni.$IM_EVENT = GoEasy.IM_EVENT;
	uni.$IM_SCENE = GoEasy.IM_SCENE;
	uni.$goEasy = goEasy;

	return {
		app,
		Pinia
	}
}