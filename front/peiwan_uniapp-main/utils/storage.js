/**
 * Storage 缓存工具
 * 支持设置过期时间，支持命名空间
 */
import { storageKey } from '@/config.js';


export default {
	/**
	 * 获取缓存
	 * @param {String} key 键名
	 * @param {any} def 默认值
	 */
	get(key, def = null) {
		const fullKey = storageKey.namespace + key;
		// 获取过期时间
		const time = parseInt(uni.getStorageSync(fullKey + storageKey.suffix));
		if (time) {
			console.log('过期时间', time, Date.now() / 1000);
			if (time < Date.now() / 1000) {
				// 已过期
				this.remove(key);
				return def;
			}
		}
		const res = uni.getStorageSync(fullKey);
		// uni-app getStorageSync 若不存在返回空字符串
		return res === '' ? def : res;
	},

	/**
	 * 设置缓存
	 * @param {String} key 键名
	 * @param {any} value 值
	 * @param {Number} expire 过期时间（秒），0为永久
	 */
	set(key, value, expire = 0) {
		const fullKey = storageKey.namespace + key;
		if (expire > 0) {
			const timestamp = Date.now() / 1000 + expire;
			uni.setStorageSync(fullKey + storageKey.suffix, timestamp + '');
		} else {
			uni.removeStorageSync(fullKey + storageKey.suffix);
		}
		uni.setStorageSync(fullKey, value);
	},

	/**
	 * 移除缓存
	 * @param {String} key 键名
	 */
	remove(key) {
		const fullKey = storageKey.namespace + key;
		uni.removeStorageSync(fullKey);
		uni.removeStorageSync(fullKey + storageKey.suffix);
	},

	/**
	 * 清除所有当前命名空间的缓存
	 */
	clear() {
		try {
			const res = uni.getStorageInfoSync();
			res.keys.forEach(item => {
				if (item.indexOf(storageKey.namespace) === 0) {
					uni.removeStorageSync(item);
				}
			});
		} catch (e) {
			console.error('Storage Clear Error:', e);
		}
	}
}
