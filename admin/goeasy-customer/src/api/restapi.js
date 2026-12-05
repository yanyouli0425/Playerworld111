import Vue from 'vue';
import { buildApiUrl, getRequestHeaders, API_ENDPOINTS } from '../utils/apiConfig';

class RestApi {
    //用户数据示例
    customers = [];
    // 店铺
    shops = [];
    // 客服代表
    agents = [];
    // 订单
    orders = [];

    findShops() {
        return this.shops;
    }

    findCustomerById(customerId) {
        return this.customers.find((customer) => customer.id === customerId);
    }

    findCustomer(username, password) {
        return this.customers.find((customer) => customer.name === username && customer.password === password);
    }

    findAgents() {
        this.agents.forEach((agent) => {
            agent.shop = this.findShopById(agent.shopId);
        })
        return this.agents;
    }

    findShopById(shopId) {
        return this.shops.find((shop) => shop.id === shopId);
    }

    findAgent(username, password) {
        return this.agents.find((agent) => agent.name === username && agent.password === password);
    }

    findAgentById(agentId) {
        return this.agents.find((agent) => agent.id === agentId);
    }

    getOrderList() {
        return this.orders;
    }

    findCustomers() {
        // 调用真实 API 获取客户列表
        const currentAgent = Vue.prototype.globalData.currentAgent;
        if (!currentAgent) {
            return Promise.resolve([]);
        }

        const token = currentAgent.token || new URLSearchParams(window.location.search).get('token');

        // 构建 API URL
        const apiUrl = buildApiUrl(API_ENDPOINTS.CUSTOMER_SERVICE.GET_CUSTOMER_LIST, {
            userId: currentAgent.id,
            token: token,
            type: currentAgent.type
        });

        // 构建请求头
        const headers = getRequestHeaders(token, {
            'X-Agent-User-Id': currentAgent.id,
            'X-Agent-Token': token,
            'X-Agent-Type': currentAgent.type,
        });

        // 调用 API 接口
        return fetch(apiUrl, {
            method: 'GET',
            headers: headers,
        })
        .then(response => response.json())
        .then(result => {
            if (result.code === 1 && result.data && result.data.list) {
                return result.data.list;
            }
            return [];
        })
        .catch(error => {
            console.error('获取客户列表失败：', error);
            return [];
        });
    }

    /**
     * 根据客户ID获取客户信息（异步）
     * @param {string} customerId 客户ID
     * @returns {Promise}
     */
    findCustomerByIdAsync(customerId) {
        const currentAgent = Vue.prototype.globalData.currentAgent;
        if (!currentAgent) {
            return Promise.resolve(null);
        }

        const token = currentAgent.token || new URLSearchParams(window.location.search).get('token');

        // 构建 API URL
        const apiUrl = buildApiUrl(API_ENDPOINTS.CUSTOMER_SERVICE.GET_CUSTOMER_INFO, {
            customer_id: customerId,
            userId: currentAgent.id,
            token: token,
            type: currentAgent.type
        });

        // 构建请求头
        const headers = getRequestHeaders(token, {
            'X-Agent-User-Id': currentAgent.id,
            'X-Agent-Token': token,
            'X-Agent-Type': currentAgent.type,
        });

        return fetch(apiUrl, {
            method: 'GET',
            headers: headers,
        })
        .then(response => response.json())
        .then(result => {
            if (result.code === 1 && result.data) {
                return result.data;
            }
            return null;
        })
        .catch(error => {
            console.error('获取客户信息失败：', error);
            return null;
        });
    }

    /**
     * 同步方法：根据客户ID获取客户信息（从缓存或API）
     * @param {string} customerId 客户ID
     * @returns {object|null}
     */
    findCustomerById(customerId) {
        // 先从本地 customers 缓存中查找
        const customer = this.customers.find((customer) => customer.id === customerId);
        if (customer) {
            return customer;
        }
        // 如果缓存中没有，返回 null（调用方需要异步获取）
        return null;
    }

    /**
     * 获取客服信息（异步）
     * @returns {Promise}
     */
    findAgentInfo() {
        const currentAgent = Vue.prototype.globalData.currentAgent;
        if (!currentAgent) {
            return Promise.resolve(null);
        }

        const token = currentAgent.token || new URLSearchParams(window.location.search).get('token');

        // 构建 API URL
        const apiUrl = buildApiUrl(API_ENDPOINTS.CUSTOMER_SERVICE.GET_AGENT_INFO, {
            userId: currentAgent.id,
            token: token,
            type: currentAgent.type
        });

        // 构建请求头
        const headers = getRequestHeaders(token, {
            'X-Agent-User-Id': currentAgent.id,
            'X-Agent-Token': token,
            'X-Agent-Type': currentAgent.type,
        });

        return fetch(apiUrl, {
            method: 'GET',
            headers: headers,
        })
        .then(response => response.json())
        .then(result => {
            if (result.code === 1 && result.data) {
                window.sessionStorage.setItem('agentInfo', JSON.stringify(result.data));
                return result.data;
            }
            return null;
        })
        .catch(error => {
            console.error('获取客服信息失败：', error);
            return null;
        });
    }

    /**
     * 获取快捷回复列表（使用后台接口）
     * 平台客服：/admin/customerService.QuickReply/index
     * 商家客服：/merchant/customerService.quickReply/index
     * @returns {Promise<Array<{id:number, owner_type:string, owner_id:number, content:string, weigh:number}>>}
     */
    getQuickReplies() {
        const currentAgent = Vue.prototype.globalData.currentAgent;
        if (!currentAgent) {
            return Promise.resolve([]);
        }

        const token = currentAgent.token || new URLSearchParams(window.location.search).get('token');

        // 根据客服类型选择后台接口
        const endpoint =
            currentAgent.type === 'admin'
                ? API_ENDPOINTS.QUICK_REPLY.ADMIN_LIST
                : API_ENDPOINTS.QUICK_REPLY.MERCHANT_LIST;

        const apiUrl = buildApiUrl(endpoint);

        const headers = getRequestHeaders(token);

        return fetch(apiUrl, {
            method: 'GET',
            headers: headers,
        })
            .then((response) => response.json())
            .then((result) => {
                if (result.code === 1 && result.data && Array.isArray(result.data.list)) {
                    return result.data.list;
                }
                // 兼容直接返回数组的情况
                if (Array.isArray(result.data)) {
                    return result.data;
                }
                return [];
            })
            .catch((error) => {
                console.error('获取快捷回复失败：', error);
                return [];
            });
    }
}

export default new RestApi();
