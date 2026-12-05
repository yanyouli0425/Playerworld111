import { primaryColor } from "@/config";
export const props = {
	title: String,
	size: {
		type: [String, Number],
		default: 32
	},
	color: {
		type: String,
		default: '#333333'
	},
	weight: {
		type: [String, Number],
		default: 'normal'
	},
	leftIcon: {
		type: [String, Boolean],
		default: 'arrow-left'
	},
	leftText: String,
	leftColor: String,
	leftSize: {
		type: [String, Number],
		default: 34
	},
	leftWeight: {
		type: [String, Number],
		default: 'normal'
	},
	rightIcon: String,
	rightText: String,
	rightSize: {
		type: [String, Number],
		default: 28
	},
	rightColor: {
		type: String,
		default: primaryColor
	},
	rightWeight: {
		type: [String, Number],
		default: 'normal'
	},
	autoBack: {
		type: Boolean,
		default: true
	},
	fixed: {
		type: Boolean,
		default: true
	},
	placeholder: {
		type: Boolean,
		default: true
	},
	bgColor: {
		type: String,
		default: "#ffffff"
	},
}