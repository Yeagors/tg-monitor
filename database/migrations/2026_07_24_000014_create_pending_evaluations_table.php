<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pending_evaluations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('filter_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default('queued')->comment('queued | submitted');
            $table->string('batch_id')->nullable()->comment('ID батча Anthropic');
            $table->timestamps();

            $table->unique(['post_id', 'filter_id']);
            $table->index(['status', 'batch_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pending_evaluations');
    }
};
