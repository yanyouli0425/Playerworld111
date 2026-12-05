<template>
    <div class="default-main customer-service-container">
        <iframe
            :src="iframeUrl"
            frameborder="0"
            width="100%"
            height="100%"
            style="min-height: calc(100vh - 120px);"
        ></iframe>
    </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useAdminInfo } from '/@/stores/adminInfo'
import { getUrl } from '/@/utils/axios'

defineOptions({
    name: 'customerService/index',
})

const adminInfo = useAdminInfo()

const iframeUrl = computed(() => {
    const baseUrl = import.meta.env.VITE_GOEASY_CUSTOMER_URL || 'https://im.playerworld.com'
    const userId = adminInfo.id || 0
    const userType = 'merchant'
    const token = adminInfo.getToken() || ''
    const apiBaseUrl = getUrl() // 获取 API 基础地址
    
    return `${baseUrl}/?userId=${userId}-${userType}&token=${token}&type=merchant&autoLogin=true&api_base_url=${encodeURIComponent(apiBaseUrl)}&shop_id=${adminInfo.shop_id}`
})
</script>

<style scoped lang="scss">
.customer-service-container {
    width: 100%;
    height: 100%;
    padding: 0;
    overflow: hidden;
}
</style>
