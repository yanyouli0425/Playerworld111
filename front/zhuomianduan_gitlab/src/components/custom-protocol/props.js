export const props = {
  modelValue: {
    type: Boolean,
    default: false
  },
  /** dual：登录页「服务协议 + 隐私协议」；protocol-list：多协议链接（如入驻页） */
  mode: {
    type: String,
    default: 'dual'
  },
  /** mode=protocol-list 时使用，项为 { id: 协议 id, label: 展示文案 } */
  protocolLinks: {
    type: Array,
    default: () => []
  },
  serviceText: {
    type: String,
    default: '服务协议'
  },
  privacyText: {
    type: String,
    default: '隐私协议'
  },
  /** 协议链接文字颜色类（Tailwind） */
  linkClass: {
    type: String,
    default: 'text-[#2f7dff]'
  },
  prefixText: {
    type: String,
    default: '我已阅读并同意'
  }
}
