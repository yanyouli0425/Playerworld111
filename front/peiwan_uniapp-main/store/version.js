import { defineStore } from 'pinia';
import { ref, computed } from 'vue';
import { versionName, versionBrand } from '@/config'
import userApi from "@/api/user";

export const useVersionStore = defineStore('version', () => {
	const version = ref({
		huawei: "",
		ios: "",
		oppo: "",
		rongyao: "",
		sanxing: "",
		vivo: "",
		xiaomi: ""
	});
	const loaded = ref(false);
	const checking = ref(false);
	const resolveChannelKey = () => {
		const key = String(versionName || "").toLowerCase();
		if (key && Object.prototype.hasOwnProperty.call(versionBrand, key)) return key;
		const platform = String(uni.getSystemInfoSync()?.platform || "").toLowerCase();
		if (platform === "ios") return "ios";
		const sys = uni.getSystemInfoSync();
		const fromSys = String(sys?.brand || sys?.deviceBrand || "").toLowerCase();
		const fromPlus = typeof plus === "undefined" ? "" : String(plus?.device?.vendor || "").toLowerCase();
		const brand = fromSys || fromPlus;
		if (brand.includes("huawei")) return "huawei";
		if (brand.includes("honor")) return "rongyao";
		if (brand.includes("xiaomi") || brand.includes("redmi")) return "xiaomi";
		if (brand.includes("oppo") || brand.includes("realme")) return "oppo";
		if (brand.includes("vivo") || brand.includes("iqoo")) return "vivo";
		if (brand.includes("samsung")) return "sanxing";
		return key || "ios";
	};

	const channelKey = computed(() => resolveChannelKey());

	const getState = computed(() => {
		if (!loaded.value) return false;
		const key = String(channelKey.value || "");
		const server = version.value?.[key];
		const local = versionBrand?.[key];
		if (!local) return false;
		return String(server || "") != String(local);
	});
	const setVersion = (info) => version.value = info || {};
	const getVersion = async (options = {}) => {
		const { force = false } = options || {};
		if (checking.value && !force) return version.value;

		checking.value = true;
		try {
			const { data } = await userApi.getVersion();
			setVersion(data);
			loaded.value = true;
			return data;
		} catch (err) {
			throw err;
		} finally {
			checking.value = false;
		}
	};
	return {
		version,
		loaded,
		checking,
		channelKey,
		getState,
		setVersion,
		getVersion
	};
});
