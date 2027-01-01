
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('artisan_id')
                ->nullable()
                ->constrained('artisans')
                ->nullOnDelete();

            $table->string('checkout_group_code', 36)
                ->nullable()
                ->index();

            $table->foreignId('destination_region_id')
                ->nullable()
                ->constrained('regions')
                ->nullOnDelete();

            $table->unsignedBigInteger('shipping_cost')
                ->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('artisan_id');
            $table->dropIndex(['checkout_group_code']);
            $table->dropConstrainedForeignId('destination_region_id');
            $table->dropColumn('shipping_cost');
        });
    }
};
