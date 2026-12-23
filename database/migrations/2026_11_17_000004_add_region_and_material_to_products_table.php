<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // nullable: produk lama belum punya region/material. Kolom `origin` TIDAK diubah.
            if (! Schema::hasColumn('products', 'region_id')) {
                $table->foreignId('region_id')->nullable()->constrained()->restrictOnDelete();
            }
            if (! Schema::hasColumn('products', 'material_id')) {
                $table->foreignId('material_id')->nullable()->constrained()->restrictOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'region_id')) {
                $table->dropConstrainedForeignId('region_id');
            }
            if (Schema::hasColumn('products', 'material_id')) {
                $table->dropConstrainedForeignId('material_id');
            }
        });
    }
};
