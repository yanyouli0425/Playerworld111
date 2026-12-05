import createAxios from '/@/utils/axios'

export const url = '/merchant/routine.AdminInfo/'

export function index() {
    return createAxios({
        url: url + 'index',
        method: 'get',
    })
}

export function postData(data: anyObj) {
    return createAxios({
        url: url + 'edit',
        method: 'post',
        data: data,
    })
}

export function log(data: anyObj) {
    return createAxios({
        url: '/merchant/auth.MerchantLog/index',
        method: 'get',
        params: data,
    })
}
