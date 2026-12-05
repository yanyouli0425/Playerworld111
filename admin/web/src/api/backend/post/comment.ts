import createAxios from '/@/utils/axios'

export const url = (url = '') => '/admin/post.Comment/' + url

export const indexUrl = url('index')
export const delUrl = url('del')

export function audit(ids: string[], auditStatus: string) {
    return createAxios(
        {
            url: url('audit'),
            method: 'POST',
            data: {
                ids: ids.join(','),
                audit_status: auditStatus,
            },
        },
        {
            showSuccessMessage: true,
        }
    )
}
