<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table): void {
            // Месячная квота real-time оценок. При превышении матчинг уходит в Batch.
            // 0 = real-time не используется (тариф целиком на Batch, для тарифов с задержкой).
            $table->unsignedInteger('monthly_realtime_quota')->default(0)->after('delay_minutes')
                ->comment('Лимит real-time оценок Claude в месяц; сверх — через Batch API');
        });
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table): void {
            $table->dropColumn('monthly_realtime_quota');
        });
    }
};
