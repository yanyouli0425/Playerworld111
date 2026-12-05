import { normalizeImg } from '@/utils/normalizeImg'

/** 从列表项/名片数据解析游戏 icon */
export function resolveGameIconSrc(source?: Record<string, unknown> | null): string {
  if (!source) return ''
  const game = source.game as Record<string, unknown> | undefined
  const raw = String(source.game_icon ?? source.gameIcon ?? game?.icon ?? '').trim()
  return raw ? normalizeImg(raw) : ''
}
