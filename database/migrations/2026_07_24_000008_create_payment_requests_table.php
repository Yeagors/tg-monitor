<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('amount', 10, 2)->comment('Сумма к оплате, ₽ (для Stars — 0)');
            $table->string('status')->default('pending');
            $table->string('gateway')->comment('fake / tbank / stars');
            $table->string('external_id')->nullable()->comment('ID платежа на стороне провайдера');
            $table->text('qr_payload')->nullable()->comment('СБП-строка / ссылка на оплату');
            $table->text('qr_url')->nullable();
            $table->json('gateway_payload')->nullable();
            $table->string('comment')->nullable();
            $table->string('failed_reason')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_requests');
    }
};
