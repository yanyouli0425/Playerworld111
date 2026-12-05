/**
 * 俱乐部常见问题 qaCardList 数据规范化
 */
export function normalizeQaCardList(data) {
  const raw = Array.isArray(data?.list) ? data.list : Array.isArray(data) ? data : [];
  const out = [];
  let idx = 0;

  const pushItem = (item, fallbackId) => {
    const question = item?.question ?? item?.title ?? item?.q ?? "";
    const answer = item?.answer ?? item?.content ?? item?.a ?? item?.description ?? "";
    if (!question && !answer) return;
    const id = item?.id ?? fallbackId ?? idx;
    out.push({
      id,
      question: String(question || "问题"),
      answer: String(answer || "暂无说明"),
    });
    idx += 1;
  };

  raw.forEach((card, cardIndex) => {
    const nested = card?.items ?? card?.qa_list ?? card?.qaList ?? card?.list ?? card?.qa_items;
    if (Array.isArray(nested) && nested.length) {
      nested.forEach((item) => pushItem(item, card?.id ?? cardIndex));
      return;
    }
    pushItem(card, card?.id ?? cardIndex);
  });

  return out;
}
