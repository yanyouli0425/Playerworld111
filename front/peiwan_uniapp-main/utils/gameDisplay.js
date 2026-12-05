/** 从列表项/名片数据解析游戏 icon */
export function resolveGameIconSrc(source) {
  if (!source) return "";
  const game = source.game;
  const raw = source.game_icon ?? source.gameIcon ?? game?.icon ?? "";
  const s = String(raw || "").trim();
  if (!s) return "";
  if (s.startsWith("http")) return s;
  const base = typeof uni !== "undefined" && uni.$imageURL ? uni.$imageURL : "";
  return s.startsWith("/") ? base + s : base + "/" + s;
}

/** 解析游戏名称 */
export function resolveGameName(source) {
  if (!source) return "";
  const game = source.game;
  return String(source.game_name ?? source.gameName ?? game?.name ?? "").trim();
}
