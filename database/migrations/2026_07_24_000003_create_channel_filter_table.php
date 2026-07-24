<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('channel_filter', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('filter_id')->constrained()->cascadeOnDelete();
            $table->foreignId('channel_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['filter_id', 'channel_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('channel_filter');
    }
};
