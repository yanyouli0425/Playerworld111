import { defineStore } from 'pinia';
import { ref, computed } from 'vue';
import { toast } from "@/utils/common.js";
import { useRoleStore } from "@/store/role.js";
import userApi from "@/api/user";
import api from "@/api/api.js";

export const useUserStore = defineStore('user', () => {
	const params = {
		avatar: "",
		background_image: "",
		accompany_home_background: "",
		gender: 0,
		has_trade_password: 0,
		id: '',
		income_amount: "",
		is_accompany: 0,
		is_merchant: 0,
		mobile: "",
		money: 0,
		nickname: "",
		score: 0,
		vip: null
	}
	const userinfo = ref({ ...params });
	const vipinfo = ref(null);
	const getUserInfo = computed(() => userinfo.value || { ...params });
	const getVipInfo = computed(() => vipinfo.value || null);

	let heartbeatTimer = null;

	const startHeartbeat = async () => {
		if (heartbeatTimer) return;

		const doHeartbeat = async () => {
			try {
				const res = await api.heartbeat({ type: 'accompany' });
				// 获取心跳间隔并转换为毫秒 (如果后端没有返回，默认用 60 秒)
				let rawInterval = Number(res.data?.heartbeat_interval) || 60;
				if (!rawInterval || rawInterval === 0) rawInterval = 60;
				if (rawInterval < 30) rawInterval = 30;
				const interval = rawInterval * 1000;

				// 每次成功后，清除旧的定时器，重新开启新的定时器
				if (heartbeatTimer) {
					clearTimeout(heartbeatTimer);
				}
				heartbeatTimer = setTimeout(doHeartbeat, interval);
			} catch (err) {
				// 如果接口报错，可以设置一个默认的重试时间或者不再重试，这里默认 60 秒后重试
				if (heartbeatTimer) {
					clearTimeout(heartbeatTimer);
				}
				heartbeatTimer = setTimeout(doHeartbeat, 60000);
			}
		};

		// 初次触发
		doHeartbeat();
	};

	const stopHeartbeat = () => {
		if (heartbeatTimer) {
			clearTimeout(heartbeatTimer);
			heartbeatTimer = null;
		}
	};

	const setUserInfo = (info) => {
		userinfo.value = info || { ...params };
		if (userinfo.value.is_accompany == 1) {
			startHeartbeat();
		} else {
			stopHeartbeat();
		}
	};
	const normalizeVipInfo = (data) => {
		if (!data || typeof data !== 'object') return null;
		const consume = data.user_consume || {};
		const consumeLevel = consume.consume_level ?? data.consume_level;
		return {
			...consume,
			...data,
			user_consume: consume,
			consume_level: consumeLevel,
			consume_level_id:
				consume.consume_level_id ?? consumeLevel?.id ?? data.consume_level_id,
			next_level: data.next_level ?? consume.next_level,
			cumulative_consumed_diamonds:
				data.cumulative_consumed_diamonds ?? consume.cumulative_consumed_diamonds,
			// 会员套餐名（青铜/白银）与消费等级名（LV.x）分离，优先保留接口 vip_name
			vip_name:
				data.vip_name ??
				data.name ??
				consume.consume_level?.name ??
				consumeLevel?.name ??
				'',
		};
	};

	const setVipInfo = (info) => {
		vipinfo.value = normalizeVipInfo(info);
	};


	const clearUser = () => {
		stopHeartbeat();
		userinfo.value = { ...params };
		vipinfo.value = null;
	};

	const getUser = async (force = false) => {
		try {
			if (!force) return userinfo.value;
			const { data } = await userApi.getUser();
			useRoleStore().setRole(data.is_accompany == 1 ? 'accompany' : 'user');
			data.id = data.id.toString();
			setUserInfo(data);
			return data;
		} catch (err) {
			console.log('获取用户信息失败', err);
			toast('获取用户信息失败');
			throw err;
		}
	};
	// 获取用户vip信息
	const getUserVip = async (force = false) => {
		try {
			if (!force) return vipinfo.value;
			const { data } = await userApi.getUserVip();
			setVipInfo(data);
			return vipinfo.value;
		} catch (err) {
			toast('获取用户vip信息失败');
			throw err;
		}
	};
	// 检查用户vip状态
	const getAllUser = async () => {
		try {
			await getUser(true)
			await getUserVip(true);
		} catch (err) {
			return false;
		}
	};
	return {
		userinfo,
		vipinfo,
		getUserInfo,
		getVipInfo,
		setUserInfo,
		setVipInfo,
		clearUser,
		getUser,
		getUserVip,
		getAllUser
	};
});