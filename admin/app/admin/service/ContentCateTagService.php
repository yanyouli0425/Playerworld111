<?php

namespace app\admin\service;

use think\facade\Db;
use app\admin\model\ContentCateTag;

/**
 * 内容分类标签配置服务类
 */
class ContentCateTagService
{
    /**
     * 获取单条内容的最终标签集（自动继承，含默认配置）
     * @param int $content_type 内容类型：1=帖子/2=陪玩/3=玩法专区
     * @param int $content_id   内容ID
     * @return array 最终有效标签集（tag_id/name/match_weight）
     */
    public function getContentFinalTags(int $content_type, int $content_id): array
    {
        // 1. 根据内容ID获取所属具体分类ID（调用项目原有内容服务，无分类则返回0）
        $cate_id = $this->getContentCateId($content_type, $content_id);
        
        // 2. 第一步：查询【具体分类】的有效标签（启用状态）→ 优先级最高
        $tags = $this->getTagsByCate($content_type, $cate_id);
        if (!empty($tags)) {
            return $tags; // 有专属分类标签，直接返回
        }
        
        // 3. 第二步：查询【该内容类型全局默认】的有效标签（content_cate_id=0）→ 次优先级
        $default_tags = $this->getTagsByCate($content_type, 0);
        if (!empty($default_tags)) {
            return $default_tags; // 有默认标签，返回默认标签
        }
        
        // 4. 无任何标签配置，返回空（后续走项目原有热门内容兜底）
        return [];
    }

    /**
     * 根据「内容类型+分类ID」查询有效标签
     * @param int $content_type 内容类型
     * @param int $cate_id      分类ID（0=默认配置）
     * @return array 标签集
     */
    public function getTagsByCate(int $content_type, int $cate_id): array
    {
        return Db::name('site_content_cate_tag')
            ->alias('c')
            ->join('site_user_tag t', 'c.tag_id = t.id')
            ->where([
                'c.content_type' => $content_type,
                'c.content_cate_id' => $cate_id,
                'c.status' => 'enable',
                't.status' => 'enable'
            ])
            ->field('t.id as tag_id, t.name, c.match_weight')
            ->order('c.match_weight desc, t.weigh asc')
            ->select()
            ->toArray();
    }

    /**
     * 获取内容的分类ID（调用项目原有内容服务）
     * @param int $content_type 内容类型：1=帖子/2=陪玩/3=玩法专区
     * @param int $content_id   内容ID
     * @return int 分类ID，无分类返回0
     */
    protected function getContentCateId(int $content_type, int $content_id): int
    {
        if ($content_id <= 0) {
            return 0;
        }

        try {
            switch ($content_type) {
                case 1: // 帖子
                    $post = Db::name('site_post')->where('id', $content_id)->find();
                    return $post ? (int)($post['cate_id'] ?? 0) : 0;
                
                case 2: // 陪玩
                    $accompany = Db::name('site_accompany')->where('id', $content_id)->find();
                    return $accompany ? (int)($accompany['game_cate_id'] ?? 0) : 0;
                
                case 3: // 玩法专区
                    $gameZone = Db::name('site_game_zone')->where('id', $content_id)->find();
                    return $gameZone ? (int)($gameZone['game_cate_id'] ?? 0) : 0;
                
                default:
                    return 0;
            }
        } catch (\Throwable $e) {
            return 0;
        }
    }
}
