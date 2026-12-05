import { baRequest } from '/@/utils/common'

export const url = (url = '') => '/admin/agreement/' + url

export const indexUrl = url('index')
export const addUrl = url('add')
export const editUrl = url('edit')
export const delUrl = url('del')
