import createAxios from '/@/utils/axios'

export const url = '/merchant/Dashboard/'

export function index() {
    return createAxios({
        url: url + 'index',
        method: 'get',
    })
}
