export const props = {
  // 是否显示
  show: {
    type: Boolean,
    default: false
  },
  // 标题
  title: {
    type: String,
    default: '请输入交易密码'
  },
  // 金额（可选，用于支付场景）
  amount: {
    type: [String, Number],
    default: ''
  },
  // 提示文字
  tips: {
    type: String,
    default: ''
  },
  // 两个密码是否需要一致（用于确认密码场景，暂时不需要，预留）
  confirm: {
    type: Boolean,
    default: false
  }
}
