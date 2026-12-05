import { PropType } from 'vue'

/** v-model：仅传出相对路径字符串数组，如 `['/upload/xx.jpg']` */
export const uploadProps = {
  modelValue: {
    type: Array as PropType<string[]>,
    default: () => []
  },
  limit: {
    type: Number,
    default: 3
  },
  maxSize: {
    type: Number,
    default: 10 // MB
  },
  accept: {
    type: String,
    default: 'image/*'
  },
  multiple: {
    type: Boolean,
    default: true
  }
}
