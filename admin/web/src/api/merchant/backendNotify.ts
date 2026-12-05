import createAxios from '/@/utils/axios'

const url = '/merchant/BackendNotify/'

export function index(params: { page?: number; limit?: number; only_unread?: number }) {
    return createAxios(
        {
            url: url + 'index',
            method: 'get',
            params,
        },
        { cancelDuplicateRequest: false }
    )
}

export function unreadCount() {
    return createAxios(
        {
            url: url + 'unreadCount',
            method: 'get',
        },
        { cancelDuplicateRequest: false }
    )
}

export function read(id: number) {
    return createAxios({
        url: url + 'read',
        method: 'post',
        data: { id },
    })
}

export function readAll() {
    return createAxios({
        url: url + 'readAll',
        method: 'post',
    })
}
