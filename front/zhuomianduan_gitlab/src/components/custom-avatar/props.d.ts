import type { PropType } from 'vue'

export const props: {
  modelValue: { type: StringConstructor; default: string }
  size: { type: NumberConstructor; default: number }
  editable: { type: BooleanConstructor; default: boolean }
  badge: { type: NumberConstructor; default: number }
  accept: { type: StringConstructor; default: string }
  maxSizeMB: { type: NumberConstructor; default: number }
  uploadFn: { type: PropType<((file: File) => unknown) | undefined>; default: undefined }
}
