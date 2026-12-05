import { defineStore } from 'pinia';
import { ref, computed } from 'vue';
import { pageRoutes, tabBarPages } from '@/config.js';
import { toast, shouldUpdateData } from "@/utils/common.js";
import userApi from "@/api/user";
import { useUserStore } from './user';
import { useRoleStore } from './role';
import storage from '@/utils/storage';

const STORAGE_KEYS = { TOKEN: 'token' };

export const useLoginStore = defineStore('login', () => {
	const token = ref(storage.get(STORAGE_KEYS.TOKEN) || '');
	const isLogin = computed(() => !!token.value);

	const safeDecode = (val) => {
		if (val === undefined || val === null) return '';
		const str = String(val);
		try {
			return decodeURIComponent(str);
		} catch (e) {
			return str;
		}
	}

	const normalizeUrl = (url) => {
		if (!url) return '';
		const str = String(url).trim();
		if (!str) return '';
		return str.startsWith('/') ? str : `/${str}`;
	}

	const splitUrl = (url) => {
		const str = String(url || '');
		const qIndex = str.indexOf('?');
		const hIndex = str.indexOf('#');
		let cutIndex = -1;
		if (qIndex !== -1 && hIndex !== -1) cutIndex = Math.min(qIndex, hIndex);
		else cutIndex = qIndex !== -1 ? qIndex : hIndex;
		if (cutIndex === -1) return { path: str, full: str };
		return { path: str.slice(0, cutIndex), full: str };
	}

	const goAfterLogin = () => {
		const onFail = () => {
			uni.reLaunch({ url: '/pages/home/index' });
		};
		uni.switchTab({ url: '/pages/home/index', fail: onFail });
	}

	const setToken = (newToken) => {
		token.value = newToken;
		storage.set(STORAGE_KEYS.TOKEN, newToken, 60 * 60 * 24 * 2.5);
		const userStore = useUserStore();
		Promise.resolve(userStore.getAllUser(true)).catch(() => { });
	}


	const clearAuth = () => {
		token.value = '';
		Object.values(STORAGE_KEYS).forEach(key => storage.remove(key));
	}

	const loginByOneClick = async (loginForm) => {
		try {
			const res1 = await userApi.mobileLoginByOneClick(loginForm);
			const data = res1.data;
			setToken(data.userInfo.token);
			try {
				const userStore = useUserStore();
				const incoming = data?.userInfo || {};
				const next = { ...userStore.userinfo, ...incoming };
				if (incoming.id !== undefined && incoming.id !== null) next.id = String(incoming.id);
				else if (incoming.user_id !== undefined && incoming.user_id !== null) next.id = String(incoming.user_id);
				userStore.setUserInfo(next);
			} catch (e) { }
			goAfterLogin();
			return '';
		} catch (err) {
			toast(err.message || '登录失败，请重试');
			throw err;
		}
	}

	const login = async (loginForm) => {
		try {
			let data;
			// #ifdef APP-PLUS || H5
			if (loginForm.loginType === 1) {
				const res1 = await userApi.mobileLoginByPassword(loginForm);
				data = res1.data;
			} else {
				const res1 = await userApi.mobileLoginByCode(loginForm);
				data = res1.data;
			}
			// #endif
			setToken(data.userInfo.token);
			try {
				const userStore = useUserStore();
				const incoming = data?.userInfo || {};
				const next = { ...userStore.userinfo, ...incoming };
				if (incoming.id !== undefined && incoming.id !== null) next.id = String(incoming.id);
				else if (incoming.user_id !== undefined && incoming.user_id !== null) next.id = String(incoming.user_id);
				userStore.setUserInfo(next);
			} catch (e) { }
			goAfterLogin();
			return '';
		} catch (err) {
			toast(err.message || '登录失败，请重试');
			throw err;
		}
	}

	const logout = () => {
		userApi.logout().finally(() => clearStorage());
	}

	const clearStorage = (goLogin = true) => {
		clearAuth();
		try {
			uni.$goEasy?.disconnect?.({
				onSuccess: function () { },
				onFailed: function () { }
			});
		} catch (e) { }
		const userStore = useUserStore();
		userStore.clearUser();

		const roleStore = useRoleStore();
		roleStore.resetRole();
		if (goLogin) return uni.reLaunch({ url: pageRoutes.login });

	}

	return {
		token,
		isLogin,
		setToken,
		clearAuth,
		login,
		loginByOneClick,
		logout,
		clearStorage
	};
});
