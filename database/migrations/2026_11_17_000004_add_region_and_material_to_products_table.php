<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('products', 'region_id')) {
            Schema::table('products', function (Blueprint $table) {
                $table->foreignId('region_id')
                    ->nullable()
                    ->constrained()
                    ->restrictOnDelete();
            });
        }

        if (!Schema::hasColumn('products', 'material_id')) {
            Schema::table('products', function (Blueprint $table) {
                $table->foreignId('material_id')
                    ->nullable()
                    ->constrained()
                    ->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'material_id')) {
                $table->dropConstrainedForeignId('material_id');
            }
        });

        // region_id tidak dihapus karena mungkin dibuat oleh migration stub.
    }
};
