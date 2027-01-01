<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'artisan_id')) {
                $table->foreignId('artisan_id')
                    ->nullable()
                    ->constrained('artisans')
                    ->nullOnDelete();
            }

            if (!Schema::hasColumn('orders', 'checkout_group_code')) {
                $table->string('checkout_group_code', 36)
                    ->nullable()
                    ->index();
            }

            if (!Schema::hasColumn('orders', 'destination_region_id')) {
                $table->foreignId('destination_region_id')
                    ->nullable()
                    ->constrained('regions')
                    ->nullOnDelete();
            }

            if (!Schema::hasColumn('orders', 'shipping_cost')) {
                $table->unsignedBigInteger('shipping_cost')
                    ->default(0);
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'checkout_group_code')) {
                $table->dropIndex(['checkout_group_code']);
                $table->dropColumn('checkout_group_code');
            }

            if (Schema::hasColumn('orders', 'destination_region_id')) {
                $table->dropConstrainedForeignId('destination_region_id');
            }

            if (Schema::hasColumn('orders', 'shipping_cost')) {
                $table->dropColumn('shipping_cost');
            }
        });
    }
};
