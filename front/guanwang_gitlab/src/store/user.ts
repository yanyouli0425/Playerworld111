import { defineStore } from "pinia";
import { getUserInfo } from "@/api/user";

export type AuthUserInfo = Record<string, unknown> & {
  nickname?: string;
  mobile?: string;
  avatar?: string;
  diamond?: number | string;
  money?: number | string;
  is_accompany?: number | string;
  is_realname?: number | string;
};

export const useAuthUserStore = defineStore("authUser", {
  state: () => ({
    userinfo: {} as AuthUserInfo,
  }),
  getters: {
    displayName: (state) =>
      String(state.userinfo?.nickname || state.userinfo?.mobile || "用户"),
    diamondBalance: (state) => {
      const v = state.userinfo?.diamond;
      if (v === undefined || v === null || v === "") return "0";
      return String(v);
    },
    isAccompany: (state) => Number(state.userinfo?.is_accompany) === 1,
    isRealnameVerified: (state) => Number(state.userinfo?.is_realname) === 1,
  },
  actions: {
    setUserInfo(payload: AuthUserInfo) {
      this.userinfo = payload || {};
    },
    clearUser() {
      this.userinfo = {};
    },
    async fetchUser(force = false) {
      if (!force && this.userinfo && Object.keys(this.userinfo).length) {
        return this.userinfo;
      }
      const res: any = await getUserInfo();
      const data = res?.data ?? res;
      const info = data?.userInfo || data?.info || data || {};
      this.userinfo = info;
      return this.userinfo;
    },
  },
  persist: true,
});
