<?php

namespace app\admin\model;

use think\Model;
use think\model\relation\BelongsTo;

/**
 * 内容分类-标签统一配置模型(0=默认配置,所有内容自动继承)
 * @property int    $id             配置ID
 * @property int    $content_type   内容类型:1=帖子,2=陪玩,3=玩法专区
 * @property int    $content_cate_id 内容分类ID:0=默认配置(该类型全局生效),非0=具体分类ID
 * @property int    $tag_id         关联标签ID
 * @property int    $match_weight   匹配权重(1-5,提升优先级)
 * @property string $status         状态:enable=启用,disable=禁用
 */
class ContentCateTag extends Model
{
    protected $name = 'site_content_cate_tag';
    protected $autoWriteTimestamp = true;

    /**
     * 关联：标签
     */
    public function tag(): BelongsTo
    {
        return $this->belongsTo(\app\admin\model\user\tag\Tag::class, 'tag_id');
    }
}
