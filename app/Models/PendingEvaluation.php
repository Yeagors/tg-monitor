<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Оценка (пост × фильтр), ожидающая обработки через Batch API.
 */
class PendingEvaluation extends Model
{
    protected $fillable = [
        'post_id',
        'filter_id',
        'user_id',
        'status',
        'batch_id',
    ];

    /**
     * @return BelongsTo<Post, $this>
     */
    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    /**
     * @return BelongsTo<Filter, $this>
     */
    public function filter(): BelongsTo
    {
        return $this->belongsTo(Filter::class);
    }
}
