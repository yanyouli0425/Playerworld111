export const props = {
  id: {
    type: [String, Number],
    default: ''
  },
  voice: {
    type: String,
    default: ''
  },
  duration: {
    type: [String, Number],
    default: 0
  },
  height: {
    type: String,
    default: '40px'
  },
  radius: {
    type: String,
    default: '10px'
  },
  size: {
    type: [String, Number],
    default: 24
  },
  showDelete: {
    type: Boolean,
    default: false
  }
}
