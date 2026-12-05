export const url = (url = '') => '/admin/accompany.gameCard/' + url

export const indexUrl = url('index')
export const editUrl = url('edit')
export const priceAuditPassUrl = url('priceAuditPass')
export const priceAuditRejectUrl = url('priceAuditReject')
export const getGameAccompanyOptionsUrl = url('getGameAccompanyOptions')

import createAxios from '/@/utils/axios'

export function getGameAccompanyOptions(gameId: number) {
    return createAxios({
        url: getGameAccompanyOptionsUrl,
        method: 'get',
        params: { game_id: gameId },
    })
}
