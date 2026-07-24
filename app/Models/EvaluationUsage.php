<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Счётчик оценок Claude за месяц по пользователю (для квот и аналитики).
 */
class EvaluationUsage extends Model
{
    protected $fillable = [
        'user_id',
        'period',
        'realtime_count',
        'batch_count',
    ];

    protected function casts(): array
    {
        return [
            'realtime_count' => 'integer',
            'batch_count' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
