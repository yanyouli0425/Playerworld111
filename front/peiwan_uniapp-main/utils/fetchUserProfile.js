/** getProfile：拉取用户资料（VIP 缓存由 api.getUserProfile 统一写入） */
export async function fetchUserProfile(params) {
  return uni.$api.getUserProfile(params);
}
