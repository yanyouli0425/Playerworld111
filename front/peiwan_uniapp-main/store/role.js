import { defineStore } from 'pinia';
import { ref } from 'vue';
import storage from '@/utils/storage';

const STORAGE_KEYS = { ROLE: 'role' };
const DEFAULT_ROLE = "user";

export const useRoleStore = defineStore('role', () => {
	const role = ref(storage.get(STORAGE_KEYS.ROLE) || DEFAULT_ROLE);

	const setRole = (newRole) => {
		role.value = newRole;
		storage.set(STORAGE_KEYS.ROLE, newRole);
	};

	const resetRole = () => {
		role.value = DEFAULT_ROLE;
		storage.set(STORAGE_KEYS.ROLE, DEFAULT_ROLE);
	};

	return {
		role,
		setRole,
		resetRole
	};
});
