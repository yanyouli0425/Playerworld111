export const props = {
  show: {
    type: Boolean,
    default: false,
  },
  version: {
    type: String,
    default: "",
  },
  currentVersion: {
    type: String,
    default: "",
  },
  isForce: {
    type: Boolean,
    default: false,
  },
  descLines: {
    type: Array,
    default: () => [],
  },
  loading: {
    type: Boolean,
    default: false,
  },
  zIndex: {
    type: [String, Number],
    default: 10080,
  },
};

