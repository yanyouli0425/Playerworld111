export const BADGE_BIO_LIMIT = 24
const segmenter = typeof Intl.Segmenter === 'function' ? new Intl.Segmenter('zh-CN', { granularity:'grapheme' }) : null
const characters = value => segmenter ? Array.from(segmenter.segment(value), item=>item.segment) : Array.from(value)
export function badgeBioText(value='') { return String(value ?? '').replace(/\s+/gu,' ').trim() }
export function isValidBadgeBio(value) { return characters(badgeBioText(value)).length <= BADGE_BIO_LIMIT }
export function badgeBioSummary(value='') {
  const text=badgeBioText(value),parts=characters(text)
  return parts.length <= BADGE_BIO_LIMIT ? text : `${parts.slice(0,BADGE_BIO_LIMIT-1).join('')}…`
}
