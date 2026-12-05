<script setup>
import { ref } from 'vue'
defineProps({ person: { type:Object, required:true }, interactive:Boolean, label:String, userCard:Boolean })
defineEmits(['activate'])
const failed = ref(false)
</script>

<template>
  <component :is="interactive ? 'button' : 'article'" :type="interactive ? 'button' : undefined" class="match-participant-card" :class="{'is-female':person.gender==='female','is-user':userCard}" :aria-label="label" @click="interactive && $emit('activate')">
    <span class="match-participant-heading">
      <span class="match-participant-avatar"><img v-if="!failed" :src="person.img || person.avatar" :alt="person.name + '头像'" draggable="false" @error="failed=true"/><span v-else>{{ person.name?.[0] }}</span></span>
      <strong class="match-participant-name" :title="person.name">{{ person.name }}</strong>
    </span>
    <small class="match-participant-uid" :title="`UID ${person.userId || person.uid}`">UID {{ person.userId || person.uid }}</small>
    <span class="match-participant-badges"><slot name="badges"/></span>
    <span class="match-participant-footer"><slot/></span>
  </component>
</template>

<style>
.match-participant-share { display:flex;flex-direction:row;align-items:baseline;justify-content:flex-end;gap:3px;width:100%;font-variant-numeric:tabular-nums; }
.match-participant-share small { color:#8794aa;font-size:9px;line-height:11px; }
.match-participant-share strong { color:var(--brand-red);font-size:11px;line-height:15px;white-space:nowrap;font-weight:700; }

.match-participant-card:not(.is-user) .match-participant-badges { grid-row:3/5;align-self:end;padding:0; }
.match-participant-card.is-user .match-participant-badges { grid-row:3;align-self:end;padding-bottom:2px; }
.match-participant-card:not(.is-user) .match-participant-footer { margin-left:32px; }
.match-participant-card.is-user .match-participant-footer { justify-self:end;width:100%;align-self:end;height:auto; }
.match-participant-card.is-female:not(.is-user) { --participant-accent:var(--brand-red); }
.match-participant-card:not(.is-user) .match-participant-name { color:var(--participant-accent); }
.match-participant-card .match-participant-badges img { filter:none;opacity:1;image-rendering:auto; }

.match-participant-card { --participant-accent:var(--brand-blue);--participant-heading-size:clamp(16px,calc((var(--match-roster-height,112px) - 24px) / 5),20px);position:relative;display:grid;grid-template-rows:var(--participant-heading-size) 13px minmax(0,1fr) 30px;row-gap:4px;min-width:0;min-height:0;width:100%;height:100%;aspect-ratio:1;padding:9px 7px 7px;border:1px solid #e0e7f2;border-radius:12px;background:#f9fbff;box-shadow:inset 0 1px 1px #fff;color:#26344b;font:inherit;text-align:left;overflow:hidden;box-sizing:border-box; }
button.match-participant-card { cursor:pointer;appearance:none;border-color:var(--participant-accent,var(--brand-blue)); }
button.match-participant-card:focus-visible { outline:2px solid #5c9ef1;outline-offset:-2px; }
.match-participant-heading { grid-column:1;grid-row:1; display:flex;align-items:center;gap:5px;min-width:0;max-width:100%;height:var(--participant-heading-size); }
.match-participant-avatar { display:grid;place-items:center;flex:none;width:var(--participant-heading-size);height:var(--participant-heading-size);aspect-ratio:1;overflow:hidden;border-radius:5px;background:#e9edf8;color:#6b96c5;font-size:12px; }
.match-participant-avatar img { display:block;width:100%;height:100%;object-fit:cover; }
.match-participant-name { display:block;flex:1;min-width:0;margin:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:var(--participant-heading-size);font-weight:650;line-height:1;letter-spacing:-.04em; }
.match-participant-uid { grid-column:1;grid-row:2; display:block;min-width:0;width:100%;margin:0;overflow:hidden;text-overflow:ellipsis;color:#8794aa;font-size:9px;line-height:13px;white-space:nowrap;font-variant-numeric:tabular-nums; }
.match-participant-badges { grid-column:1;grid-row:3; display:flex;align-items:flex-start;align-self:end;gap:5px;min-width:0;max-width:100%;padding:0 0 2px; }
.match-participant-badges>img { flex:none;width:25px;height:25px;object-fit:contain; }
.match-participant-badges>span:not(.user-identity-badges):not(.match-participant-gender) { font-size:9px;color:#7293b9; }
.match-participant-gender { flex:none;font-size:14px;line-height:25px; }.match-participant-gender.male { color:var(--brand-blue); }.match-participant-gender.female { color:var(--brand-red); }
.match-participant-footer { grid-column:1;grid-row:4; display:flex;align-items:flex-end;justify-content:flex-end;min-width:0;max-width:100%;min-height:0;margin:0;padding:0;white-space:nowrap; }
.match-participant-footer>b { font-size:11px;line-height:14px;color:var(--brand-red);font-weight:650;overflow:hidden;text-overflow:ellipsis; }
.match-participant-footer>small { overflow:hidden;text-overflow:ellipsis;font-size:8px;line-height:12px;color:#97a4b8; }
.match-participant-card .match-participant-badges>.user-identity-badges.is-compact { --identity-badge-height:min(20px,calc((var(--match-roster-height,112px) - 18px) / 4.416667));gap:2px; }
@media(max-width:374px) { .match-participant-card .match-participant-badges>.user-identity-badges.is-compact { --identity-badge-height:min(20px,calc((var(--match-roster-height,112px) - 18px) / 4.416667)); } .match-participant-card { padding:7px 6px 6px;row-gap:3px; }.match-participant-uid { grid-column:1;grid-row:2; font-size:8px; }.match-participant-badges>img { width:22px;height:22px; }.match-participant-gender { line-height:22px; }.match-participant-footer>b { font-size:10px; } }
</style>
