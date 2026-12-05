/** 俱乐部常见问题 qaCardList 数据规范化（对齐 App utils/clubQa.js） */
export type ClubQaItem = {
  id: string | number
  question: string
  answer: string
}

export function normalizeQaCardList(data: unknown): ClubQaItem[] {
  const raw = Array.isArray((data as { list?: unknown[] })?.list)
    ? (data as { list: unknown[] }).list
    : Array.isArray(data)
      ? data
      : []
  const out: ClubQaItem[] = []
  let idx = 0

  const pushItem = (item: Record<string, unknown>, fallbackId?: string | number) => {
    const question = item?.question ?? item?.title ?? item?.q ?? ''
    const answer = item?.answer ?? item?.content ?? item?.a ?? item?.description ?? ''
    if (!question && !answer) return
    const id = item?.id ?? fallbackId ?? idx
    out.push({
      id: id as string | number,
      question: String(question || '问题'),
      answer: String(answer || '暂无说明')
    })
    idx += 1
  }

  raw.forEach((card, cardIndex) => {
    const c = card as Record<string, unknown>
    const nested = c?.items ?? c?.qa_list ?? c?.qaList ?? c?.list ?? c?.qa_items
    if (Array.isArray(nested) && nested.length) {
      nested.forEach(item => pushItem(item as Record<string, unknown>, c?.id as string | number ?? cardIndex))
      return
    }
    pushItem(c, (c?.id as string | number) ?? cardIndex)
  })

  return out
}
