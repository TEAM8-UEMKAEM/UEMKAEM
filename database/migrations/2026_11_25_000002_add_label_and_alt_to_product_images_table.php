<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan kolom opsional label & alt pada tabel product_images
     * untuk galeri multi-slide halaman detail produk (PBI #24).
     */
    public function up(): void
    {
        if (! Schema::hasTable('product_images')) {
            return;
        }

        $needsLabel = ! Schema::hasColumn('product_images', 'label');
        $needsAlt = ! Schema::hasColumn('product_images', 'alt');

        if (! $needsLabel && ! $needsAlt) {
            return;
        }

        Schema::table('product_images', function (Blueprint $table) use ($needsLabel, $needsAlt) {
            if ($needsLabel) {
                $table->string('label')->nullable()->after('path');
            }
            if ($needsAlt) {
                $table->string('alt')->nullable()->after($needsLabel ? 'label' : 'path');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('product_images')) {
            return;
        }

        $dropColumns = [];
        if (Schema::hasColumn('product_images', 'label')) {
            $dropColumns[] = 'label';
        }
        if (Schema::hasColumn('product_images', 'alt')) {
            $dropColumns[] = 'alt';
        }

        if ($dropColumns !== []) {
            Schema::table('product_images', function (Blueprint $table) use ($dropColumns) {
                $table->dropColumn($dropColumns);
            });
        }
    }
};
