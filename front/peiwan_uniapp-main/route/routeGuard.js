// utils/routeGuard.js
import { authPages, tabBarPages } from '@/config.js'
import { useLoginStore } from '@/store/login'
import { useModalStore } from '@/store/modal'

const routeGuard = {
	install(app) {
		this.addInterceptors()
		if (app) { this.addGlobalMixin(app) }
	},

	// 注册全局混入
	addGlobalMixin(app) {
		const self = this
		app.mixin({
			onShow() {
				// #ifdef MP-WEIXIN
				const pages = getCurrentPages()
				if (pages.length > 0) {
					const currentPage = pages[pages.length - 1]
					if (currentPage && currentPage.route) {
						// 只在 TabBar 页面执行检查
						const path = currentPage.route.startsWith('/') ? currentPage.route : `/${currentPage.route}`
						if (tabBarPages.includes(path)) {
							const pageConfig = self.getPageConfig(currentPage.route)
							if (pageConfig.requiresAuth && !self.checkAuth()) {
								self.handleUnauthorizedAccess()
							}
						}
					}
				}
				// #endif
			}
		})
	},

	// 需要拦截的路由方法列表
	// #ifdef MP-WEIXIN
	interceptorMethods: ['navigateTo', 'redirectTo', 'reLaunch'],
	// #endif
	// #ifndef MP-WEIXIN
	interceptorMethods: ['navigateTo', 'redirectTo','switchTab', 'reLaunch'],
	// #endif
	// 添加拦截器
	addInterceptors() {
		this.interceptorMethods.forEach(method => {
			uni.addInterceptor(method, {
				invoke: (args) => { return this.handleInvoke(method, args) },
				fail: (err) => { console.error(`[路由守卫] ${method} 失败:`, err) }
			})
		})
	},

	// 获取页面配置信息
	getPageConfig(path) {
		const cleanPath = path.split('?')[0].split('#')[0] // 同时处理查询参数和hash
		console.log('当前页面配置1:', cleanPath)
		// 处理 path 开头可能没有 / 的情况，config.js 中通常是 /pages/...
		const normalizedPath = cleanPath.startsWith('/') ? cleanPath : `/${cleanPath}`
		return { requiresAuth: authPages.includes(normalizedPath) }
	},

	// 处理拦截逻辑
	handleInvoke(methodName, options) {
		try {
			// 参数校验
			if (!options.url) {
				console.error(`[路由守卫] ${methodName} 需要提供url参数`)
				return false
			}
			const { url, params = {} } = options

			const pageConfig = this.getPageConfig(url)
			// 权限检查
			if (pageConfig.requiresAuth && !this.checkAuth()) {
				this.handleUnauthorizedAccess()
				return false // 拦截跳转
			}
			// 处理 params 参数，拼接到 url 上
			// 注意：uni.addInterceptor 拦截后，如果返回 true 或 undefined，会继续执行原方法
			// 但原方法使用的是原始 args，所以如果我们要修改 url（比如拼接 params），
			// 我们需要直接修改传入的 options 对象引用，或者取消原方法执行自己调用（容易死循环）。
			// uni.addInterceptor 的 invoke 回调接收的 args 是引用，直接修改它会影响后续执行。

			if (params && Object.keys(params).length) {
				const queryString = this.buildQueryString(params)
				if (queryString) {
					// 判断 url 是否已经包含 ?
					options.url = url.includes('?') ? `${url}&${queryString.slice(1)}` : `${url}${queryString}`
				}
			}

			return true // 放行
		} catch (error) {
			console.error(`[路由守卫] 逻辑错误:`, error)
			return true // 出错时默认放行，避免阻塞
		}
	},

	// 构建查询字符串
	buildQueryString(params) {
		const queryString = Object.entries(params)
			.filter(([_, value]) => value !== undefined && value !== null) // 过滤掉undefined和null
			.map(([key, value]) => {
				// 处理数组和对象参数
				const encodedValue = typeof value === 'object' ?
					encodeURIComponent(JSON.stringify(value)) :
					encodeURIComponent(value)
				return `${encodeURIComponent(key)}=${encodedValue}`
			})
			.join('&')
		return queryString ? `?${queryString}` : ''
	},

	// 检查认证状态
	checkAuth() {
		const loginStore = useLoginStore()
		return loginStore.isLogin
	},

	// 处理未授权访问
	handleUnauthorizedAccess() {
		const modalStore = useModalStore()
		// 检查是否已经显示了授权弹窗
		if (!modalStore.status) modalStore.isOpen()
	}
}

export default routeGuard