
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_rates', function (Blueprint $table) {
            $table->id();

            $table->foreignId('origin_region_id')
                ->constrained('regions')
                ->cascadeOnDelete();

            $table->foreignId('destination_region_id')
                ->constrained('regions')
                ->cascadeOnDelete();

            $table->unsignedInteger('base_weight_grams')->default(1000);
            $table->unsignedBigInteger('base_cost');
            $table->unsignedBigInteger('additional_cost_per_kg')->default(0);

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->unique(
                ['origin_region_id', 'destination_region_id'],
                'shipping_rates_origin_destination_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_rates');
    }
};
