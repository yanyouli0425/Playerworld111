import createAxios from '/@/utils/axios'

export const url = (url = '') => '/merchant/activity.activity/' + url

export const indexUrl = url('index')
export const addUrl = url('add')
export const editUrl = url('edit')
export const delUrl = url('del')

export function getRegistrationList(activityId: number, page: number = 1, limit: number = 10) {
    return createAxios({
        url: url('getRegistrationList'),
        method: 'get',
        params: { activity_id: activityId, page, limit },
    })
}
