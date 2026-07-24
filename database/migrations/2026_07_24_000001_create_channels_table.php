<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('channels', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tg_id')->nullable()->comment('Внутренний ID канала в Telegram');
            $table->string('username')->nullable()->comment('@username публичного канала');
            $table->string('title');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique('tg_id');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('channels');
    }
};
