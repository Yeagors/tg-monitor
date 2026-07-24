<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Результат оценки поста фильтром: подходит/нет + объяснение от Claude.
 */
class MatchResult extends Model
{
    protected $fillable = [
        'post_id',
        'filter_id',
        'matched',
        'reason',
        'model',
        'notified_at',
    ];

    protected function casts(): array
    {
        return [
            'matched' => 'boolean',
            'notified_at' => 'datetime',
        ];
    }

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
