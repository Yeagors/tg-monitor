<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('filters', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('niche')->default('sale')->comment('Ниша: sale/rent/jobs');
            $table->text('criteria')->comment('Критерии на естественном языке — их читает Claude');
            $table->json('keywords')->nullable()->comment('Ключевые слова для дешёвого пре-фильтра (OR)');
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('delay_minutes')->default(0)->comment('Задержка уведомления (free-тир)');
            $table->timestamps();

            $table->index(['user_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('filters');
    }
};
