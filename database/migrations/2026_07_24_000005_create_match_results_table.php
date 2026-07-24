<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('match_results', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('filter_id')->constrained()->cascadeOnDelete();
            $table->boolean('matched');
            $table->text('reason')->nullable()->comment('Почему подходит/не подходит — от Claude');
            $table->string('model')->nullable()->comment('Каким моделью принято решение');
            $table->timestamp('notified_at')->nullable();
            $table->timestamps();

            // Один пост оценивается фильтром ровно один раз
            $table->unique(['post_id', 'filter_id']);
            $table->index(['filter_id', 'matched']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('match_results');
    }
};
