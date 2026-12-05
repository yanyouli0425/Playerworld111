import createAxios from '/@/utils/axios'

export const url = (url = '') => '/admin/post.Post/' + url

export const indexUrl = url('index')
export const addUrl = url('add')
export const editUrl = url('edit')
export const delUrl = url('del')

export function audit(ids: string[], auditStatus: string, auditRemark = '') {
    return createAxios(
        {
            url: url('audit'),
            method: 'POST',
            data: {
                ids: ids.join(','),
                audit_status: auditStatus,
                audit_remark: auditRemark,
            },
        },
        {
            showSuccessMessage: true,
        }
    )
}
