import fs from 'fs'

const badClose = '</' + 'motion' + '>'
const goodClose = '</' + 'div' + '>'
const badOpen = '<' + 'motion'
const goodOpen = '<' + 'div'

const files = [
  'D:/work_project-11/重庆陪玩/zhuomianduan_gitlab/src/views/order/components/AfterSaleDialog.vue'
]

for (const p of files) {
  let s = fs.readFileSync(p, 'utf8')
  s = s.split(badClose).join(goodClose)
  s = s.split(badOpen).join(goodOpen)
  fs.writeFileSync(p, s)
  console.log(p, 'done')
}
