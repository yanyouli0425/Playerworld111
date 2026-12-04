import { assetPath } from './assetPaths.js'

const icons = {
  "genshin": "/images/games/genshin.jpg",
  "starrail": "/images/games/starrail.jpg",
  "zenless": "/images/games/zenless.jpg",
  "wuthering": "/images/games/wuthering.jpg",
  "fantasy": "/images/games/fantasy.jpg",
  "justice": "/images/games/justice.jpg",
  "tft": "/images/games/tft.jpg",
  "crossfire": "/images/games/crossfire.jpg",
  "naraka": "/images/games/naraka.jpg",
  "identity": "/images/games/identity.jpg",
  "eggy": "/images/games/eggy.jpg",
  "wherewinds": "/images/games/wherewinds.jpg",
  "lifeafter": "/images/games/lifeafter.jpg",
  "sky": "/images/games/sky.jpg",
  "honor": "/images/games/honor.jpg",
  "peace": "/images/games/peace.jpg",
  "delta": "/images/games/delta.jpg",
  "league": "/images/games/league.png",
  "valorant": "/images/games/valorant.png",
  "counterstrike": "/images/games/counterstrike.ico"
}

export default Object.fromEntries(Object.entries(icons).map(([id, path]) => [id, assetPath(path)]))
