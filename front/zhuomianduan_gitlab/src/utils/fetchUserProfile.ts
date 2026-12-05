import { get_user_profile } from '@/api/user'

/** getProfile：拉取用户资料（VIP 缓存由 api.get_user_profile 统一写入） */
export async function fetchUserProfile(params?: { user_id?: string }) {
  return get_user_profile(params)
}
