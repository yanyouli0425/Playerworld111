export const props = {
  show: {
    type: Boolean,
    default: false,
  },
  cacheKey: {
    type: String,
    default: "post_protocol_agreed",
  },
  title: {
    type: String,
    default: "用户协议与隐私政策",
  },
  cancelText: {
    type: String,
    default: "拒绝",
  },
  confirmText: {
    type: String,
    default: "同意并继续",
  },
  userProtocolType: {
    type: [String, Number],
    default: "1",
  },
  privacyProtocolType: {
    type: [String, Number],
    default: "2",
  },
};

