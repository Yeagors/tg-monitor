<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_requests', function (Blueprint $table): void {
            // Период оплаты: monthly | annual. Влияет на сумму и срок подписки.
            $table->string('period')->default('monthly')->after('plan_id');
        });
    }

    public function down(): void
    {
        Schema::table('payment_requests', function (Blueprint $table): void {
            $table->dropColumn('period');
        });
    }
};
