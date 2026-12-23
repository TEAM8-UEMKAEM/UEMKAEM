<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Migrasi tabel `reviews` untuk PBI #28 (Rate & Review oleh Buyer).
     * Menggunakan guard Schema::hasTable agar aman saat merge antar-branch.
     */
    public function up(): void
    {
        if (! Schema::hasTable('reviews')) {
            Schema::create('reviews', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $table->unsignedBigInteger('order_item_id')->nullable()->index();
                $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->unsignedTinyInteger('rating'); // 1 sampai 5
                $table->text('comment');
                $table->string('photo_path')->nullable();
                $table->timestamps();

                $table->unique(['order_id', 'product_id', 'user_id'], 'reviews_order_product_user_unique');
                $table->index(['order_id', 'user_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
