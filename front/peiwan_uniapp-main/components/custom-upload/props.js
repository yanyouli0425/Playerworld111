export const props = {
	fileList: {
		type: Array,
		default: () => []
	},
	modelValue: {
		type: [Array, String],
		default: () => []
	},
	// 接受的文件类型
	accept: {
		type: String,
		default: "image"
	},
	disabled: {
		type: Boolean,
		default: false
	},
	// 图片或视频拾取模式，当accept为image类型时设置capture可选额外camera可以直接调起摄像头
	capture: {
		type: [String, Array],
		default: () => ['album', 'camera']
	},
	// 最大选择图片的数量
	limit: {
		type: Number,
		default: 52
	},
	// 是否可以多选
	multiple: {
		type: Boolean,
		default: true
	},
	// 字段名称，可以赋值方便
	name: String,
	// 宽高大小 默认rpx
	width: Number,
	height: Number,
	size: {
		type: [String, Number],
		default: 160
	},
	// 默认100M 限制文件大小  可以自行设置  单位M
	maxSize: {
		type: [String, Number],
		default: 100
	},
	//  背景图片
	bgImage: {
		type: String,
		default: "upload"
	}
}