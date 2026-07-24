<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table): void {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->decimal('price', 10, 2)->default(0)->comment('Цена за период, ₽');
            $table->unsignedSmallInteger('stars_price')->default(0)->comment('Цена в Telegram Stars (XTR)');
            $table->unsignedSmallInteger('period_days')->default(30);
            $table->unsignedSmallInteger('filters_limit')->default(1)->comment('Сколько активных фильтров разрешено');
            $table->unsignedSmallInteger('delay_minutes')->default(0)->comment('Задержка уведомлений на тарифе');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
