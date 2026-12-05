<?php

namespace app\admin\model\accompany;

use think\Model;
use think\model\relation\BelongsTo;

/**
 * 评价标签关联模型
 * @property int $id         ID
 * @property int $review_id 评价ID
 * @property int $tag_id    标签ID
 */
class ReviewTagRelation extends Model
{
    protected $name = 'site_review_tag_relation';
    protected $autoWriteTimestamp = 'create_time';

    /**
     * 关联评价
     * @return BelongsTo
     */
    public function review(): BelongsTo
    {
        return $this->belongsTo(Review::class, 'review_id', 'id');
    }

    /**
     * 关联标签
     * @return BelongsTo
     */
    public function tag(): BelongsTo
    {
        return $this->belongsTo(ReviewTag::class, 'tag_id', 'id');
    }
}
