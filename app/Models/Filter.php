<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Niche;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Пользовательский фильтр: критерии на естественном языке + набор каналов.
 */
class Filter extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'niche',
        'criteria',
        'keywords',
        'is_active',
        'delay_minutes',
    ];

    protected function casts(): array
    {
        return [
            'niche' => Niche::class,
            'keywords' => 'array',
            'is_active' => 'boolean',
            'delay_minutes' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Каналы, за которыми следит фильтр
     *
     * @return BelongsToMany<Channel, $this>
     */
    public function channels(): BelongsToMany
    {
        return $this->belongsToMany(Channel::class);
    }

    /**
     * @return HasMany<MatchResult, $this>
     */
    public function matchResults(): HasMany
    {
        return $this->hasMany(MatchResult::class);
    }
}
