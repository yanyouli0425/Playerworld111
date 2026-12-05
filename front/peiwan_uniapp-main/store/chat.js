import { defineStore } from 'pinia';
import { ref } from 'vue';

export const useChatStore = defineStore('chat', () => {
	// 消息总未读数
	const totalUnreadCount = ref(0);

	// 设置总未读数
	const setTotalUnreadCount = (count) => {
		totalUnreadCount.value = count;
	};

	return {
		totalUnreadCount,
		setTotalUnreadCount
	};
});
