export const url = (url = '') => '/admin/merchant.Club/' + url

export const indexUrl = url('index')
export const addUrl = url('add')
export const editUrl = url('edit')
export const delUrl = url('del')
export const auditPassUrl = url('auditPass')
export const auditRejectUrl = url('auditReject')
export const getDepositInfoUrl = url('getDepositInfo')
export const manageDepositUrl = url('manageDeposit')
export const setNewStoreUrl = url('setNewStore')
export const setHomeClubUrl = url('setHomeClub')

import createAxios from '/@/utils/axios'

export function setNewStore(id: number, value: number) {
    return createAxios(
        {
            url: setNewStoreUrl,
            method: 'post',
            data: { id, value },
        },
        {
            showSuccessMessage: true,
        }
    )
}

export function setHomeClub(id: number, value: number) {
    return createAxios(
        {
            url: setHomeClubUrl,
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

