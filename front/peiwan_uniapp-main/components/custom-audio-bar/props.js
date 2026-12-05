export const props = {
    voice: {
        type: String,
        default: ''
    },
    height: {
        type: String,
        default: '60rpx'
    },
    size: {
        type: String,
        default: '40rpx'
    },
    duration: {
        type: [Number, String],
        default: 0
    },
    id: {
        type: [Number, String],
        required: true
    }
}
