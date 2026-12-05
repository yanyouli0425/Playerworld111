import createAxios from '/@/utils/axios'
import { baTableApi } from '/@/api/common'

export const url = (url = '') => '/merchant/PaymentAccount/' + url

export const indexUrl = url('index')
export const addUrl = url('add')
export const editUrl = url('edit')
export const delUrl = url('del')

export function index() {
    return createAxios({
        url: indexUrl,
        method: 'get',
    })
}

export function add(data: anyObj) {
    return createAxios({
        url: addUrl,
        method: 'post',
        data,
    })
}

export function edit(data: anyObj) {
    return createAxios({
        url: editUrl,
        method: 'post',
        data,
    })
}

export function del(ids: string) {
    return createAxios({
        url: delUrl,
        method: 'post',
        data: { ids },
    })
}
