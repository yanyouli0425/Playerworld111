import { defineStore } from 'pinia';
import { ref } from 'vue';

export const useModalStore = defineStore('modal', () => {
	const status = ref(false);

	const isOpen = () => {
		if (!status.value) status.value = true;
	};

	const clearStatus = () => { status.value = false; };

	return {
		status,
		isOpen,
		clearStatus
	};
});
