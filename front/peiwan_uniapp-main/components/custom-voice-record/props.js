export const props = {
  // 语音地址
  modelValue: {
    type: String,
    default: "",
  },
  // 语音时长
  duration: {
    type: [Number, String],
    default: 0,
  },
  // 是否只读 (不可录制/删除)
  readonly: {
    type: Boolean,
    default: false,
  },
  // 最大录音时长(秒)
  maxDuration: {
    type: Number,
    default: 60,
  },
};
