<script setup>
import { computed } from 'vue'
import { findPlayerLevel, getPlayerLevelBadge } from '../data/playerLevels.js'
const props = defineProps({ player: { type: Object, required: true }, status: { type: String, default: '' }, showClub: Boolean })
const level = computed(() => findPlayerLevel(props.player.level))

</script>
<template>
  <div class="order-player-identity" :class="{'is-female':player.gender==='female'}">
    <img class="order-player-portrait" :src="player.img" :alt="player.name" loading="lazy"/>
    <div class="order-player-copy"><div class="order-player-name"><strong :title="player.name">{{player.name}}</strong><span v-if="level" class="order-player-level" :title="level.value" :aria-label="level.value"><img :src="getPlayerLevelBadge(player.level,player.gender)" alt=""/>{{ level.isStar ? '明星' : `LV.${level.number}` }}</span><span v-else class="order-player-level is-unverified">等级待认证</span></div><small class="order-player-id" :title="`UID ${player.userId}`">UID {{player.userId}}</small><small v-if="showClub && player.shop" class="order-player-club" :title="`@${player.shop}`">@{{player.shop}}</small></div>
  </div>
</template>
<style scoped>
.order-player-identity { display:flex;align-items:center;gap:8px;flex:1;min-width:0;color:#4c6b94; }
.order-player-portrait { width:32px;height:32px;flex:none;object-fit:cover;border:1px solid white;border-radius:10px; }
.order-player-copy { flex:1;min-width:0; }.order-player-name { display:flex;align-items:center;flex-wrap:wrap;gap:3px 5px;min-width:0; }.order-player-name>strong { font-size:12px;font-weight:650;line-height:1.4;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:100%; }
.order-player-level { display:inline-flex;align-items:center;gap:2px;flex:none;font-size:8px;font-weight:600;color:var(--brand-blue-ink);padding:1px 4px 1px 2px;border:1px solid #ffffffed;border-radius:6px;background:linear-gradient(145deg,#ffffffe8,#cfe4ff85);box-shadow:inset 0 1px white; }.order-player-level>img { width:14px;height:14px;object-fit:contain; }.order-player-level.is-unverified { font-size:8px;color:#8fa3bc;padding:3px 4px; }
.order-player-identity.is-female .order-player-level:not(.is-unverified) { color:var(--brand-red-ink);background:linear-gradient(145deg,#ffffffe8,#ffe0e885); }
.order-player-id { display:block;margin-top:3px;font-size:8px;line-height:1.4;color:#93a7c1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap; }.order-player-progress { display:block;margin-top:3px;font-size:9px;line-height:1.4;color:#819bbb; }.order-player-progress.active { color:#38849b; }
.order-player-club { display:block;margin-top:4px;font-size:9px;line-height:1.5;color:#7292bb;overflow-wrap:anywhere; }
</style>
