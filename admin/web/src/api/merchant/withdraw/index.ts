import createAxios from '/@/utils/axios'

export const url = (url = '') => '/merchant/Withdraw/' + url

export const indexUrl = url('index')
export const applyUrl = url('apply')
export const getAvailableAmountUrl = url('getAvailableAmount')
export const calculateFeeUrl = url('calculateFee')

export function apply(data: anyObj) {
    return createAxios({
        url: applyUrl,
        method: 'post',
        data,
    })
}

export function getAvailableAmount(params: anyObj) {
    return createAxios({
        url: getAvailableAmountUrl,
        method: 'get',
        params,
    })
}

export function calculateFee(params: anyObj) {
    return createAxios({
        url: calculateFeeUrl,
        method: 'get',
        params,
    })
}
