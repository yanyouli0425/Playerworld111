import { modalButton } from "@/config.js";

export const props = {
	show: {
		type: Boolean,
		default: false
	},
	width: {
		type: [String, Number],
		default: 550
	},
	title: {
		type: String,
		default: '温馨提示'
	},
	content: String,
	size: {
		type: [String, Number],
		default: 30
	},
	weight: {
		type: String,
		default: 'normal'
	},
	color: {
		type: String,
		default: '#333333'
	},
	titleSize: {
		type: [String, Number],
		default: 34
	},
	titleWeight: {
		type: String,
		default: 'bold'
	},
	titleColor: {
		type: String,
		default: '#333333'
	},
	align: {
		type: String,
		default: 'center'
	},
	round: { // 圆角
		type: [String, Number],
		default: 24
	},
	zIndex: { // 层级
		type: [String, Number],
		default: 10075
	},
	closeOnClickOverlay: { // 点击遮罩是否关闭弹窗
		type: Boolean,
		default: true
	},
	cancelText: {
		type: String,
		default: "取消"
	},
	confirmText: {
		type: String,
		default: "确定"
	},
	showCancelButton: { // 是否显示取消按钮
		type: Boolean,
		default: true
	},
	showConfirmButton: { // 是否显示确认按钮
		type: Boolean,
		default: true
	},
	openType: String,
	asyncClose: { // 是否异步关闭
		type: Boolean,
		default: true
	},
	loading: { // 是否显示loading状态
		type: Boolean,
		default: false
	},
	modalButtonType: {
		type: String,
		default: modalButton
	}
}