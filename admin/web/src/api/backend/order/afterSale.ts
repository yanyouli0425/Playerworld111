export const url = (url = '') => '/admin/accompany.AfterSale/' + url

export const indexUrl = url('index')
export const processUrl = url('process')
export const detailUrl = url('detail')

import createAxios from '/@/utils/axios'

export function getDetail(id: number) {
    return createAxios({
        url: detailUrl,
        method: 'get',
        params: { id },
    })
}
