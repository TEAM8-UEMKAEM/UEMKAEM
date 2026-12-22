<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel galeri gambar produk untuk halaman detail produk (PBI #24).
     * Memakai guard Schema::hasTable agar aman saat merge antar-branch.
     */
    public function up(): void
    {
        if (! Schema::hasTable('product_images')) {
            Schema::create('product_images', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->string('path');
                $table->string('label')->nullable();
                $table->string('alt')->nullable();
                $table->unsignedTinyInteger('sort_order')->default(1);
                $table->boolean('is_primary')->default(false);
                $table->timestamps();

                $table->unique(['product_id', 'sort_order']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_images');
    }
};
