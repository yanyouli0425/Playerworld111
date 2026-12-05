export const props = {
  scene: {
    type: String,
    default: 'login'
  },
  localeLabel: {
    type: String,
    default: '简体中文'
  },
  defaultMode: {
    type: String,
    default: 'code'
  },
  allowSSO: {
    type: Boolean,
    default: true
  },
  allowRegister: {
    type: Boolean,
    default: true
  }
}
