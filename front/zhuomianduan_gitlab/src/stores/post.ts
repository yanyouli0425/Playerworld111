import { defineStore } from 'pinia'
import { ref } from 'vue'

interface PostStatus {
  is_liked?: boolean
  like_count?: number
  is_collected?: boolean
  collect_count?: number
  comment_count?: number
}

export const usePostStore = defineStore('post', () => {
  const postStatusMap = ref<Map<string, PostStatus>>(new Map())
  const deletedPostIds = ref<Set<string>>(new Set())

  const updatePostStatus = (id: string | number, status: Partial<PostStatus>) => {
    const key = String(id)
    const existing = postStatusMap.value.get(key) || {}
    postStatusMap.value.set(key, { ...existing, ...status })
  }

  const markPostAsDeleted = (id: string | number) => {
    deletedPostIds.value.add(String(id))
  }

  const markPostAsBlocked = (id: string | number) => {
    deletedPostIds.value.add(String(id)) // Can reuse deleted logic for UI hiding
  }

  return {
    postStatusMap,
    deletedPostIds,
    updatePostStatus,
    markPostAsDeleted,
    markPostAsBlocked
  }
})
