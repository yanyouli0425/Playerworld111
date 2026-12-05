import axios, {
  type AxiosInstance,
  type InternalAxiosRequestConfig,
} from "axios";
import { ElMessage } from "element-plus";
import { useLoginStore } from "@/store/login";

export const TOKEN_HEADER_KEY = "ba-user-token";
export const AUTH_TOKEN_KEY = "pw_token";

const service: AxiosInstance = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL,
  timeout: 20000,
  headers: { "Content-Type": "application/json" },
});

service.interceptors.request.use((config: InternalAxiosRequestConfig) => {
  const loginStore = useLoginStore();
  const token = loginStore.token || localStorage.getItem(AUTH_TOKEN_KEY) || "";
  if (token && config.headers) {
    config.headers[TOKEN_HEADER_KEY] = token;
  }
  config.headers = config.headers || {};
  config.headers["Form-type"] = "app";
  config.headers["X-Client-Type"] = "web";
  return config;
});

service.interceptors.response.use(
  (response) => {
    const body = response.data;
    const silent = (response.config as InternalAxiosRequestConfig & { silent?: boolean }).silent;
    if (body && typeof body.code === "number" && body.code !== 1) {
      const msg = body.msg || body.message || "请求失败";
      if (!silent) ElMessage.error(msg);
      return Promise.reject(new Error(msg));
    }
    return body;
  },
  (error) => {
    ElMessage.error(error.message || "网络异常");
    return Promise.reject(error);
  }
);

export default service;
