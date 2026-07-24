<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('channel_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('tg_message_id')->comment('ID сообщения в канале');
            $table->longText('text')->nullable();
            $table->string('link')->nullable()->comment('Ссылка на оригинальный пост');
            $table->timestamp('posted_at')->nullable();
            $table->json('raw')->nullable()->comment('Сырой апдейт от MadelineProto');
            $table->timestamps();

            // Дедупликация: один и тот же пост из канала не обрабатываем дважды
            $table->unique(['channel_id', 'tg_message_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};
