export const props = {
  modelValue: String,
  size: {
    type: Number,
    default: 72
  },
  editable: {
    type: Boolean,
    default: true
  },
  badge: {
    type: Number,
    default: 0
  },
  accept: {
    type: String,
    default: 'image/*'
  },
  maxSizeMB: {
    type: Number,
    default: 10
  },
  uploadFn: {
    type: Function,
    default: undefined
  }
}
