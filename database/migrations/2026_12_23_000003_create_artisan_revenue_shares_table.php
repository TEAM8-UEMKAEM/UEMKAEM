<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('artisan_revenue_shares')) {
            Schema::create('artisan_revenue_shares', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $table->foreignId('artisan_id')->constrained('artisans')->cascadeOnDelete();
                $table->foreignId('payout_id')->nullable()->constrained('artisan_payouts')->nullOnDelete();
                $table->unsignedBigInteger('gross_amount');
                $table->unsignedBigInteger('refund_adjustment')->default(0);
                $table->decimal('platform_fee_percent', 5, 2);
                $table->unsignedBigInteger('platform_fee_amount');
                $table->unsignedBigInteger('net_artisan_amount');
                $table->string('status')->default('available')->index();
                $table->timestamp('calculated_at')->useCurrent();
                $table->timestamps();

                $table->unique(['order_id', 'artisan_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('artisan_revenue_shares');
    }
};
