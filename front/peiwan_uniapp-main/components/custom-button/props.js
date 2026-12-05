import { primaryColor } from "@/config";

export const props = {
    text: String,
    color: { // 按钮颜色
        type: String,
        default: "linear-gradient( 0deg, #92C3FF 0%,#59A3FF 100%)"
    },
    size: { // 字体大小
        type: [String, Number],
        default: 32
    },
    fontColor: { // 字体大小
        type: [String, Number],
        default: "#FFFFFF"
    },
    weight: { // 字体大小
        type: String,
        default: "normal"
    },
    width: { // 宽度
        type: [String, Number],
        default: "100%"
    },
    height: { // 高度
        type: [String, Number],
        default: "88rpx"
    },
    plain: { // 是否镂空
        type: Boolean,
        default: false
    },
    shape: { // 按钮形状 square | circle
        type: String,
        default: "circle"
    },
    radius: { // 圆角
        type: [String, Number],
        default: "16rpx"
    },
    borderColor: String,
    loading: { // 是否loading
        type: Boolean,
        default: false
    },
    disabled: {
        type: Boolean,
        default: false
    },
    stop: {
        type: Boolean,
        default: true
    },

}
