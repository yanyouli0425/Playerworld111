import axios from "axios";
import { ElMessage } from "element-plus";
import type {
  AxiosInstance,
  AxiosResponse,
  InternalAxiosRequestConfig,
} from "axios";
import { useUserStore } from "@/store";
const service: AxiosInstance = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL
});
const userStore = useUserStore();
// 请求拦截器
service.interceptors.request.use(
  (config: InternalAxiosRequestConfig) => {
    // 添加 token 等逻辑
    const token = userStore.token;
    if (token && config.headers) {
      config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
  },
  (error) => {
    return Promise.reject(error);
  }
);

// 响应拦截器
service.interceptors.response.use(
  (response: AxiosResponse) => {
    const { data, status } = response;
    if (status === 200) {
      return data;
    } else {
      ElMessage.error(data.message || "Error");
      return Promise.reject(new Error(data.message || "Error"));
    }
  },
  (error) => {
    ElMessage.error(error.message || "Network Error");
    return Promise.reject(error);
  }
);

export default service;
