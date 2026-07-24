<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Пост из отслеживаемого канала.
 */
class Post extends Model
{
    protected $fillable = [
        'channel_id',
        'tg_message_id',
        'text',
        'link',
        'posted_at',
        'raw',
    ];

    protected function casts(): array
    {
        return [
            'tg_message_id' => 'integer',
            'posted_at' => 'datetime',
            'raw' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Channel, $this>
     */
    public function channel(): BelongsTo
    {
        return $this->belongsTo(Channel::class);
    }

    /**
     * @return HasMany<MatchResult, $this>
     */
    public function matchResults(): HasMany
    {
        return $this->hasMany(MatchResult::class);
    }
}
