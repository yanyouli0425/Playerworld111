import axios, {
  type AxiosInstance,
  type AxiosRequestConfig,
  type AxiosResponse,
  type InternalAxiosRequestConfig
} from 'axios'
import router from '@/router'
import { showMessage } from './status' // 自定义状态码处理

// 定义接口返回数据的格式
interface ApiResponse<T = any> {
  code: number
  data: T
  message: string
  success: boolean
}
const baseApi = import.meta.env.VITE_VUE_APP_BASE_API
const AUTH_TOKEN_KEY = 'pw_token'
const TOKEN_HEADER_KEY = 'ba-user-token'
// 创建 axios 实例
const service: AxiosInstance = axios.create({
  baseURL: baseApi, // 从环境变量读取
  timeout: 15000, // 请求超时时间
  headers: { 'Content-Type': 'application/json;charset=utf-8'}
})

// 请求拦截器
service.interceptors.request.use(
  (config: InternalAxiosRequestConfig) => {
    const token = localStorage.getItem(AUTH_TOKEN_KEY) || ''
    if (token) {
      config.headers = config.headers || {}
      config.headers[TOKEN_HEADER_KEY] = token
    }
    return config
  },
  (error: any) => {
    return Promise.reject(error)
  }
)

// 响应拦截器
service.interceptors.response.use(
  (response: AxiosResponse) => {
    const { data } = response

    // 根据业务状态码处理
    if ([401,303].includes(data.code)) {
      window.dispatchEvent(
        new CustomEvent('pw-unauthorized', { detail: { redirect: router.currentRoute.value.fullPath } })
      )
      return Promise.reject(new Error('登录状态已过期，请重新登录'))
    }

    if (data.code !== 1) {
      const silent = (response.config as { silent?: boolean }).silent
      if (!silent) {
        showMessage(data.code, data.msg || data.message)
      }
      return Promise.reject(new Error(data.msg || data.message || '请求失败'))
    }

    return data.data
  },
  (error: any) => {
    // HTTP 状态码处理
    const { response } = error
    if (response) {
      const status = response.status
      showMessage(status)
      if (status === 401) {
        window.dispatchEvent(
          new CustomEvent('pw-unauthorized', { detail: { redirect: router.currentRoute.value.fullPath } })
        )
      }
      return Promise.reject(response.data)
    }

    if (!window.navigator.onLine) {
      return Promise.reject(new Error('网络不可用，请检查网络连接'))
    }
    return Promise.reject(error)
  }
)

// 封装通用请求方法
const request = {
  get<T = any>(url: string, params?: any, config?: AxiosRequestConfig): Promise<ApiResponse<T>> {
    return service.get(url, { params, ...config })
  },

  post<T = any>(
    url: string,
    data?: any,
    config?: AxiosRequestConfig & { silent?: boolean }
  ): Promise<ApiResponse<T>> {
    return service.post(url, data, config)
  },

  put<T = any>(url: string, data?: any, config?: AxiosRequestConfig): Promise<ApiResponse<T>> {
    return service.put(url, data, config)
  },

  delete<T = any>(url: string, data?: any, config?: AxiosRequestConfig): Promise<ApiResponse<T>> {
    return service.delete(url, { data, ...config })
  },

  // 文件上传
  upload<T = any>(url: string, file: File): Promise<ApiResponse<T>> {
    const formData = new FormData()
    formData.append('file', file)
    formData.append('driver', 'alioss')
    return service.post(url, formData, {
      headers: { 'Content-Type': 'multipart/form-data' }
    })
  }
}

export default request
