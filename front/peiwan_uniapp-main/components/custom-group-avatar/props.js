export const props = {
  /** [{ avatar, nickname, role, user_id }] */
  members: {
    type: Array,
    default: () => [],
  },
  /** 展示尺寸 rpx */
  size: {
    type: [String, Number],
    default: 96,
  },
  /** 仅用于离屏合成，不展示网格 */
  canvasOnly: {
    type: Boolean,
    default: false,
  },
};
