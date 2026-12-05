import createAxios from '/@/utils/axios'

export const url = (url = '') => '/admin/diamond.Package/' + url

export const indexUrl = url('index')
export const addUrl = url('add')
export const editUrl = url('edit')
export const delUrl = url('del')

/** 获取现金-钻石转换比例（1元对应钻石数） */
export function getCashRatio() {
    return createAxios<{ diamond_cash_ratio: number }>({
        url: url('getCashRatio'),
        method: 'get',
    })
}
