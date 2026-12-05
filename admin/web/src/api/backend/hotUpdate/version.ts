import createAxios from '/@/utils/axios'

export const url = (url = '') => '/admin/hotUpdate.Version/' + url

export const indexUrl = url('index')
export const addUrl = url('add')
export const editUrl = url('edit')
export const delUrl = url('del')
export const setLatestUrl = url('setLatest')

export function setLatest(data: { id: number }) {
    return createAxios(
        {
            url: setLatestUrl,
            method: 'post',
            data,
        },
        {
            showSuccessMessage: true,
        }
    )
}

