import { defineStore } from "pinia";
import {
  loginByCode,
  loginByPassword,
  logout as logoutApi,
} from "@/api/user";
import { AUTH_TOKEN_KEY } from "@/utils/authRequest";
import { useAuthUserStore } from "@/store/user";

export const useLoginStore = defineStore("login", {
  state: () => ({
    token: (localStorage.getItem(AUTH_TOKEN_KEY) || "") as string,
  }),
  getters: {
    isLogin: (state) => !!state.token,
  },
  actions: {
    setToken(token: string) {
      this.token = token || "";
      if (this.token) localStorage.setItem(AUTH_TOKEN_KEY, this.token);
      else localStorage.removeItem(AUTH_TOKEN_KEY);
    },
    clearAuth() {
      this.setToken("");
    },
    async login(payload: {
      mobile: string;
      password?: string;
      captcha?: string;
      loginType: 1 | 2;
      keep?: 1 | 0;
    }) {
      const res: any =
        payload.loginType === 1
          ? await loginByPassword(payload)
          : await loginByCode(payload);
      const data = res?.data ?? res;
      const userInfo = data?.userInfo || data?.userinfo || {};
      const token = userInfo?.token || data?.token || "";
      this.setToken(String(token || ""));
      const userStore = useAuthUserStore();
      if (userInfo && Object.keys(userInfo).length) {
        userStore.setUserInfo(userInfo);
      } else {
        await userStore.fetchUser(true);
      }
      return data;
    },
    async logout(callServer = false) {
      if (callServer) {
        try {
          await logoutApi();
        } catch {
          /* ignore */
        }
      }
      this.clearAuth();
      useAuthUserStore().clearUser();
    },
  },
  persist: true,
});
