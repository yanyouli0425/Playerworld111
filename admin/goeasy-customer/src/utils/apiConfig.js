/**
 * API 配置工具
 * 用于统一管理 API 域名和接口路径
 */

/**
 * 获取 API 基础地址
 * @returns {string} API 基础地址
 */
export function getApiBaseUrl() {
    // 优先从 URL 参数获取（用于动态配置）
    const urlParams = new URLSearchParams(window.location.search);
    const urlApiBaseUrl = urlParams.get('api_base_url');
    if (urlApiBaseUrl) {
        return urlApiBaseUrl;
    }

    // 从环境变量获取
    const envApiBaseUrl = process.env.VUE_APP_API_BASE_URL;
    if (!envApiBaseUrl) {
        // 如果没有配置，使用当前域名
        return window.location.origin;
    }

    // 如果设置为 'getCurrentDomain'，使用当前域名
    if (envApiBaseUrl === 'getCurrentDomain') {
        return window.location.protocol + '//' + window.location.host;
    }

    return envApiBaseUrl;
}

/**
 * 获取 API 入口文件路径
 * @returns {string} API 入口文件路径
 */
export function getApiEntryPath() {
    return process.env.VUE_APP_API_ENTRY_PATH || '/index.php';
}

/**
 * 构建完整的 API URL
 * @param {string} endpoint API 端点（如：/api/customerService/getCustomerList）
 * @param {Object} params URL 参数对象
 * @returns {string} 完整的 API URL
 */
export function buildApiUrl(endpoint, params = {}) {
    const baseUrl = getApiBaseUrl();
    const entryPath = getApiEntryPath();
    
    // 确保 endpoint 以 / 开头
    const normalizedEndpoint = endpoint.startsWith('/') ? endpoint : '/' + endpoint;
    
    // 构建基础 URL
    let url = `${baseUrl}${entryPath}${normalizedEndpoint}`;
    
    // 添加 URL 参数
    const queryString = Object.keys(params)
        .filter(key => params[key] !== null && params[key] !== undefined && params[key] !== '')
        .map(key => `${encodeURIComponent(key)}=${encodeURIComponent(params[key])}`)
        .join('&');
    
    if (queryString) {
        url += (url.includes('?') ? '&' : '?') + queryString;
    }
    
    return url;
}

/**
 * 获取请求头
 * @param {string} token 认证 token
 * @param {Object} additionalHeaders 额外的请求头
 * @returns {Object} 请求头对象
 */
export function getRequestHeaders(token = '', additionalHeaders = {}) {
    const headers = {
        'Content-Type': 'application/json',
        'batoken': token || '',
        ...additionalHeaders
    };
    
    return headers;
}

/**
 * API 端点常量
 */
export const API_ENDPOINTS = {
    // 客服管理（前台 API）
    CUSTOMER_SERVICE: {
        GET_CUSTOMER_LIST: '/api/customerService/getCustomerList',
        GET_CUSTOMER_INFO: '/api/customerService/getCustomerInfo',
        GET_AGENT_INFO: '/api/customerService/getAgentInfo',
    },
    // 快捷回复（后台接口）
    QUICK_REPLY: {
        ADMIN_LIST: '/admin/customerService.QuickReply/index',
        MERCHANT_LIST: '/merchant/customerService.quickReply/index',
    },
    // 敏感词过滤
    SENSITIVE_WORD: {
        FILTER: '/admin/sensitiveWord/sensitiveWordFilter',
        MERCHANT_FILTER: '/merchant/sensitiveWord/filter',
    }
};
