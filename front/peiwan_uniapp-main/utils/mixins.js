import { primaryColor } from '@/config.js'
import { test, timeFormat } from '@/uni_modules/uview-plus';

export const addUnit = (size, unit = "rpx") => {
	if ((typeof size === 'string' && (size.endsWith('px') || size.endsWith('%'))) || size == 'auto') unit = ''
	return size + unit
}

export const is_null = (value) => { return test.isEmpty(value) }
export const is_phone = (value) => { return test.mobile(value) }
export const is_idCard = (value) => { return test.idCard(value) }
/**
 * 时间格式化函数
 * @param time <String> 任何合法的时间格式、秒或毫秒的时间戳
 * @param format <String> 时间格式，可选。默认为yyyy-mm-dd，年为"yyyy"，月为"mm"，日为"dd"，时为"hh"，分为"MM"，秒为"ss"，格式可以自由搭配
 * @returns {string} 如： yyyy:mm:dd，yyyy-mm-dd，yyyy年mm月dd日，yyyy年mm月dd日 hh时MM分ss秒，yyyy/mm/dd/，MM:ss等组合
 */
export const time_format = (date, format = "yyyy-mm-dd hh:MM:ss") => timeFormat(date, format)

export default {
	data() {
		return {
			primaryColor,
			customInputStyle: {
				backgroundColor: '#F7F8FA',
				padding: '20rpx 30rpx',
				borderRadius: "20rpx",
			}
		}
	},
	methods: {
		addUnit,
		is_null,
		is_phone,
		is_idCard,
		time_format,
		time_format,
	}
}