// 对Date的扩展，将 Date 转化为指定格式的String
// 月(M)、日(d)、小时(H)、分(m)、秒(s)、季度(q) 可以用 1-2 个占位符，
// 年(y)可以用 1-4 个占位符，毫秒(S)只能用 1 个占位符(是 1-3 位的数字)
// 例子：
// (new Date()).format("yyyy-MM-dd HH:mm:ss.S") ==> 2006-07-02 08:09:04.423
// (new Date()).format("yyyy-M-d H:m:s.S")      ==> 2006-7-2 8:9:4.18

// eslint-disable-next-line @typescript-eslint/no-unused-vars
interface Date {
  format(fmt: any): string
  parse(value: any, fmt: any): void
  addDays(d: any): void
  addHour(h: any): void
  addMinute(mi: any): void
  addWeeks(w: any): void
  addMonths(m: any): void
  addYears(y: any): void
  isLeapYear(): void
  getQuarter(): void
  getDifference(date1:any, date2:any): void
}
// eslint-disable-next-line no-extend-native
Date.prototype.format = function (fmt: any) {
  const time: {
    'M+': any
    'd+': any
    'H+': any
    'm+': any
    's+': any
    'q+': any
    S: any
    w: any
  } = {
    'M+': this.getMonth() + 1, // 月份
    'd+': this.getDate(), // 日
    'H+': this.getHours(), // 小时
    'm+': this.getMinutes(), // 分
    's+': this.getSeconds(), // 秒
    'q+': Math.floor((this.getMonth() + 3) / 3), // 季度
    S: this.getMilliseconds(),
    w: this.getDay()
    // 毫秒
  }
  if (/(y+)/.test(fmt)) {
    fmt = fmt.replace(
      RegExp.$1,
      (this.getFullYear() + '').substr(4 - RegExp.$1.length)
    )
  }
  if (fmt) {
    type oTime = keyof typeof time
    for (const k in time) {
      const item = time[k as oTime]
      if (new RegExp('(' + k + ')').test(fmt)) {
        fmt = fmt.replace(
          RegExp.$1,
          RegExp.$1.length === 1
            ? item
            : ('00' + item).substr(('' + item).length)
        )
      }
    }
  }
  return fmt
}

/**
 * 增加天数
 * @param d
 */
// eslint-disable-next-line no-extend-native
Date.prototype.addDays = function (d) {
  this.setDate(this.getDate() + d)
  return this
}

/**
 * 增加小时
 * @param mi
 */
// eslint-disable-next-line no-extend-native
Date.prototype.addHour = function (h) {
  // this.setDate(this.getDate() + h/24);
  this.setHours(
    this.getHours() + h,
    this.getMinutes(),
    this.getSeconds(),
    this.getMilliseconds()
  )
  return this
}

/**
 * 增加分钟
 * @param mi
 */
// eslint-disable-next-line no-extend-native
Date.prototype.addMinute = function (mi) {
  this.setMinutes(
    this.getMinutes() + mi,
    this.getSeconds(),
    this.getMilliseconds()
  )
  return this
}

/**
 * 增加周
 */
// eslint-disable-next-line no-extend-native
Date.prototype.addWeeks = function (w) {
  this.addDays(w * 7)
  return this
}

/**
 * 增加月
 */
// eslint-disable-next-line no-extend-native
Date.prototype.addMonths = function (m) {
  const d = this.getDate()
  this.setMonth(this.getMonth() + m)

  if (this.getDate() < d) {
    this.setDate(0)
  }
  return this
}

/**
 * 增加年
 */
// eslint-disable-next-line no-extend-native
Date.prototype.addYears = function (y) {
  const m = this.getMonth()
  this.setFullYear(this.getFullYear() + y)

  if (m < this.getMonth()) {
    this.setDate(0)
  }
  return this
}

// JS判断闰年代码
// eslint-disable-next-line no-extend-native
Date.prototype.isLeapYear = function () {
  const Year = this.getFullYear()
  if ((Year % 4 === 0 && Year % 100 !== 0) || Year % 400 === 0) {
    return true
  } else {
    return false
  }
}
// 拓展季度
// eslint-disable-next-line no-extend-native
Date.prototype.getQuarter = function () {
  const currMonth = this.getMonth() + 1
  return Math.floor(currMonth % 3 === 0 ? currMonth / 3 : currMonth / 3 + 1)
}

// 计算相差天数
// eslint-disable-next-line no-extend-native
Date.prototype.getDifference = function (date1, date2) {
  const diffInMilliseconds = Math.abs(new Date(date2).getTime() - new Date(date1).getTime())
  return Math.ceil(diffInMilliseconds / (1000 * 60 * 60 * 24))
}
