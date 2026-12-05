/**
 * 时间戳转换为年月日格式
 * @param timestamp 时间戳（秒或毫秒）
 * @param format 输出格式，默认"YYYY-MM-DD"
 * @returns 格式化后的日期字符串
 */
export const timestampToDate = (timestamp: number | string, format: string = 'YYYY-MM-DD'): string => {
  let ts = Number(timestamp)
  // 处理秒级时间戳
  if (ts.toString().length === 10) {
    ts *= 1000
  }
  const date = new Date(ts)
  const year = date.getFullYear()
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')
  return format
    .replace('YYYY', year.toString())
    .replace('MM', month)
    .replace('DD', day)
}

/**
 * 时间戳转换为年月日时分秒格式
 * @param timestamp 时间戳（秒或毫秒）
 * @param format 输出格式，默认"YYYY-MM-DD HH:mm:ss"
 * @returns 格式化后的日期时间字符串
 */
export const timestampToDateTime = (timestamp: number | string, format: string = 'YYYY-MM-DD HH:mm:ss'): string => {
  let ts = Number(timestamp)
  if (ts.toString().length === 10) {
    ts *= 1000
  }
  const date = new Date(ts)
  const year = date.getFullYear()
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')
  const hours = String(date.getHours()).padStart(2, '0')
  const minutes = String(date.getMinutes()).padStart(2, '0')
  const seconds = String(date.getSeconds()).padStart(2, '0')
  return format
    .replace('YYYY', year.toString())
    .replace('MM', month)
    .replace('DD', day)
    .replace('HH', hours)
    .replace('mm', minutes)
    .replace('ss', seconds)
}