import createAxios from '/@/utils/axios'

const controllerUrl = '/admin/user.tag.Tag/'

export function url() {
    return controllerUrl
}

export function statistics(id: number) {
    return createAxios({
        url: controllerUrl + 'statistics',
        method: 'get',
        params: {
            id: id,
        },
    })
}
