import fs from 'fs'

const early =
  'D:/work_project-11/重庆陪玩/zhuomianduan_gitlab/src/views/order/components/EarlyEndDialog.vue'
let e = fs.readFileSync(early, 'utf8')
e = e.replace(
  /\s*<div class="mt-5">[\s\S]*?placeholder="请输入补充说明" \/>\s*<\/div>\s*/,
  '\n'
)
fs.writeFileSync(early, e)

const after =
  'D:/work_project-11/重庆陪玩/zhuomianduan_gitlab/src/views/order/components/AfterSaleDialog.vue'
let a = fs.readFileSync(after, 'utf8')
a = a.split('<motion').join('<div').split('</motion>').join('</motion>')
fs.writeFileSync(after, a)

console.log('early remark:', e.includes('remark'))
console.log('after motion count:', (a.match(/motion/g) || []).length)
