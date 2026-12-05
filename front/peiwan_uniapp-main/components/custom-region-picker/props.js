
export const props = {
  show: {
    type: Boolean,
    default: false
  },
  defaultRegion: {
    type: Array,
    default: () => []
  },
  title: {
    type: String,
    default: '所在地区'
  }
}
