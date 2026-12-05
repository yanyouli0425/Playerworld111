import createAxios from '/@/utils/axios'

export function getMerchantRules() {
    return createAxios({
        url: '/merchant/auth.Rule/index',
        method: 'get',
    })
}
