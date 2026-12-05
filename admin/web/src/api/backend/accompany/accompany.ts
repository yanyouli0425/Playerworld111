export const url = (url = '') => '/admin/accompany.accompany/' + url

export const indexUrl = url('index')
export const addUrl = url('add')
export const editUrl = url('edit')
export const delUrl = url('del')
export const auditPassUrl = url('auditPass')
export const auditRejectUrl = url('auditReject')
export const getDepositInfoUrl = url('getDepositInfo')
export const manageDepositUrl = url('manageDeposit')
export const setHotUrl = url('setHot')

import createAxios from '/@/utils/axios'

export function setHot(id: number, value: number) {
    return createAxios(
        {
            url: setHotUrl,
            method: 'post',
            data: { id, value },
        },
        {
            showSuccessMessage: true,
        }
    )
}

export function getDepositInfo(id: number) {
    return createAxios({
        url: getDepositInfoUrl,
        method: 'get',
        params: { id },
    })
}

export function manageDeposit(data: anyObj) {
    return createAxios(
        {
            url: manageDepositUrl,
            method: 'post',
            data,
        },
        {
            showSuccessMessage: true,
        }
    )
}
