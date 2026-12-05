<template>
  <el-config-provider :locale="locale">
    <router-view />
  </el-config-provider>
</template>

<script setup lang="ts">
import zhCn from "element-plus/dist/locale/zh-cn.mjs";
import { computed } from "vue";

const locale = computed(() => zhCn);
</script>
<style>
/* 确保基础样式 */
#app {
  font-family: Arial, sans-serif;
}
</style>
