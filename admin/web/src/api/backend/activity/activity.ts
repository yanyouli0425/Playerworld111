import createAxios from '/@/utils/axios'

export const url = (url = '') => '/admin/activity.activity/' + url

export const indexUrl = url('index')
export const addUrl = url('add')
export const editUrl = url('edit')
export const delUrl = url('del')

export function draw(id: number) {
    return createAxios({
        url: url('draw'),
        method: 'post',
        data: { id },
    })
}

export function grantReward(activityId: number) {
    return createAxios({
        url: url('grantAllRewards'),
        method: 'post',
        data: { id: activityId },
    })
}

export function getRegistrationList(activityId: number, page: number = 1, limit: number = 10) {
    return createAxios({
        url: url('getRegistrationList'),
        method: 'get',
        params: { activity_id: activityId, page, limit },
    })
}

export function grantSingleReward(registrationId: number) {
    return createAxios({
        url: url('grantReward'),
        method: 'post',
        data: { registration_id: registrationId },
    })
}
