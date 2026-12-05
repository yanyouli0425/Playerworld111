export const props = {
    src: String,
    shape: { // 头像形状，默认圆形
        type: String,
        default: 'circle'
    },
    size: { // 头像大小，默认转rpx
        type: [String, Number],
        default: 80
    },
    disabled: { // 是否禁用
        type: Boolean,
        default: true
    },
}