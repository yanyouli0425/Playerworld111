import { defineStore } from 'pinia';
import { ref } from 'vue';

export const usePostStore = defineStore('post', () => {
  // 存储帖子状态变更 Map<id, { is_liked, like_count, comment_count, collect_count, ... }>
  const postStatusMap = ref(new Map());
  // 存储已删除的帖子 ID Set<id>
  const deletedPostIds = ref(new Set());

  /**
   * 更新帖子状态
   * @param {String|Number} id 帖子ID
   * @param {Object} status 变更的字段
   */
  const updatePostStatus = (id, status) => {
    if (!id) return;
    const current = postStatusMap.value.get(String(id)) || {};
    postStatusMap.value.set(String(id), { ...current, ...status });
  };

  /**
   * 标记帖子为删除
   * @param {String|Number} id 帖子ID
   */
  const markPostAsDeleted = (id) => {
    if (!id) return;
    deletedPostIds.value.add(String(id));
    // 删除后可以移除状态更新中的记录，因为已经删除了
    postStatusMap.value.delete(String(id));
  };

  /**
   * 标记帖子为不感兴趣
   * @param {String|Number} id 帖子ID
   */
  const markPostAsBlocked = (id) => {
    if (!id) return;
    deletedPostIds.value.add(String(id));
    postStatusMap.value.delete(String(id));
  };

  /**
   * 同步列表数据
   * @param {Array} list 页面列表数据的 ref.value
   */
  const syncList = (list) => {
    if (!Array.isArray(list)) return;

    // 倒序遍历以便安全删除
    for (let i = list.length - 1; i >= 0; i--) {
      const item = list[i];
      const idStr = String(item.id);

      // 1. 检查是否已删除
      if (deletedPostIds.value.has(idStr)) {
        list.splice(i, 1);
        continue;
      }

      // 2. 检查是否有状态更新
      if (postStatusMap.value.has(idStr)) {
        const updates = postStatusMap.value.get(idStr);
        // 合并更新字段
        Object.keys(updates).forEach(key => {
          if (item[key] !== undefined || updates[key] !== undefined) {
            item[key] = updates[key];
          }
        });
        // 兼容处理 likes / like_count
        if (updates.like_count !== undefined) {
          if (item.likes !== undefined) item.likes = updates.like_count;
        }
      }
    }
  };

  return {
    postStatusMap,
    deletedPostIds,
    updatePostStatus,
    markPostAsDeleted,
    markPostAsBlocked,
    syncList
  };
});
