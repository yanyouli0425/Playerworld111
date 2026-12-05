export interface LoginForm {
  username: string
  password: string
}

export interface UserInfo {
  id: number
  username: string
  avatar: string
  email: string
  phone?: string
  createdAt: string
}
