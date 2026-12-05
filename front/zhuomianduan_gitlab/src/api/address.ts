import request from '@/utils/request'

export type AreaOption = { label: string; value: string | number }

/** 省市区联动：无参省列表；province 市列表；province+city 区列表 */
export const get_area = (params?: { province?: string | number; city?: string | number }) =>
  request.get('/api/ajax/area', params) as unknown as Promise<AreaOption[]>

export type UserAddressItem = {
  id: string | number
  receiver_name?: string
  receiver_mobile?: string
  city?: (string | number)[] | string
  city_text?: string
  address?: string
  is_default?: number
  postal_code?: string
}

export const get_user_address_list = () =>
  request.get('/api/address/getList') as unknown as Promise<{ list: UserAddressItem[] }>

export const add_address = (data: Record<string, unknown>) => request.post('/api/address/add', data)

export const edit_address = (data: Record<string, unknown>) => request.post('/api/address/edit', data)

export const delete_address = (data: { id: string | number }) => request.post('/api/address/delete', data)

export const set_default_address = (data: { id: string | number }) => request.post('/api/address/setDefault', data)
