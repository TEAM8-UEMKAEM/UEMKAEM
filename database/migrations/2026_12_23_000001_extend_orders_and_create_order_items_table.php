<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'artisan_id')) {
                $table->foreignId('artisan_id')->nullable()->after('user_id')->constrained('artisans')->nullOnDelete();
            }
            if (! Schema::hasColumn('orders', 'product_id')) {
                $table->foreignId('product_id')->nullable()->after('artisan_id')->constrained('products')->nullOnDelete();
            }
            if (! Schema::hasColumn('orders', 'refunded_amount')) {
                $table->decimal('refunded_amount', 12, 2)->default(0)->after('total_amount');
            }
            if (! Schema::hasColumn('orders', 'completed_at')) {
                $table->timestamp('completed_at')->nullable()->after('status');
            }
        });

        if (! Schema::hasTable('order_items')) {
            Schema::create('order_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
                $table->foreignId('artisan_id')->constrained('artisans')->restrictOnDelete();
                $table->string('product_name');
                $table->unsignedInteger('quantity')->default(1);
                $table->unsignedBigInteger('unit_price');
                $table->unsignedBigInteger('subtotal');
                $table->decimal('platform_fee_percent', 5, 2)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');

        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'completed_at')) {
                $table->dropColumn('completed_at');
            }
            if (Schema::hasColumn('orders', 'refunded_amount')) {
                $table->dropColumn('refunded_amount');
            }
            if (Schema::hasColumn('orders', 'product_id')) {
                $table->dropConstrainedForeignId('product_id');
            }
            if (Schema::hasColumn('orders', 'artisan_id')) {
                $table->dropConstrainedForeignId('artisan_id');
            }
        });
    }
};
