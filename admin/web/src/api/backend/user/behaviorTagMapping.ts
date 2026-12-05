import createAxios from '/@/utils/axios'

const controllerUrl = '/admin/user.BehaviorTagMapping/'

export function url() {
    return controllerUrl
}

export function test(id: number, behaviorData: anyObj) {
    return createAxios({
        url: controllerUrl + 'test',
        method: 'post',
        data: {
            id: id,
            behavior_data: behaviorData,
        },
    })
}
