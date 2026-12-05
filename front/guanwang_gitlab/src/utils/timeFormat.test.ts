import { timestampToDate, timestampToDateTime } from './timeFormat'

// 测试毫秒级时间戳
const msTimestamp = 1773995002000
// 测试秒级时间戳
const sTimestamp = 1773995002

console.log('=== 时间戳转换测试 ===')
console.log('毫秒级时间戳:', msTimestamp)
console.log('默认格式:', timestampToDate(msTimestamp))
console.log('自定义格式:', timestampToDate(msTimestamp, 'YYYY年MM月DD日'))
console.log('秒级时间戳:', sTimestamp)
console.log('默认格式:', timestampToDate(sTimestamp))
console.log('\n=== 时间戳转时分秒测试 ===')
console.log('默认格式:', timestampToDateTime(msTimestamp))
console.log('自定义格式:', timestampToDateTime(msTimestamp, 'YYYY/MM/DD HH:mm'))