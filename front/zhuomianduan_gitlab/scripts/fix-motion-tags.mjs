import fs from 'fs'

const tagWrong = 'motion'
const tagRight = 'div'

for (const f of process.argv.slice(2)) {
  let s = fs.readFileSync(f, 'utf8')
  s = s.replace(new RegExp(`</${tagWrong}>`, 'g'), `</${tagRight}>`)
  s = s.replace(new RegExp(`<${tagWrong}(\\s|>)`, 'g'), `<${tagRight}$1`)
  fs.writeFileSync(f, s)
  console.log('fixed', f)
}
