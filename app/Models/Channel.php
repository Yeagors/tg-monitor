<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Telegram-канал, за которым следит слушатель.
 */
class Channel extends Model
{
    protected $fillable = [
        'tg_id',
        'username',
        'title',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'tg_id' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Post, $this>
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    /**
     * Фильтры пользователей, которые следят за этим каналом
     *
     * @return BelongsToMany<Filter, $this>
     */
    public function filters(): BelongsToMany
    {
        return $this->belongsToMany(Filter::class);
    }
}
