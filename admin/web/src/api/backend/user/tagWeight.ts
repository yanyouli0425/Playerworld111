import createAxios from '/@/utils/axios'

const controllerUrl = '/admin/user.tag.TagWeight/'

export function url() {
    return controllerUrl
}

export function getUserTags(userId: number) {
    return createAxios({
        url: controllerUrl + 'getUserTags',
        method: 'get',
        params: {
            user_id: userId,
        },
    })
}

export function adjustWeight(userId: number, tagId: number, weight: number) {
    return createAxios({
        url: controllerUrl + 'adjustWeight',
        method: 'post',
        data: {
            user_id: userId,
            tag_id: tagId,
            weight: weight,
        },
    })
}

export function resetTag(userId: number, tagId: number) {
    return createAxios({
        url: controllerUrl + 'resetTag',
        method: 'post',
        data: {
            user_id: userId,
            tag_id: tagId,
        },
    })
}
