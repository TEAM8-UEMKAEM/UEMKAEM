<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('artisan_payouts')) {
            Schema::create('artisan_payouts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('artisan_id')->constrained('artisans')->cascadeOnDelete();
                $table->unsignedBigInteger('amount');
                $table->string('status')->default('pending')->index();
                $table->string('bank_name');
                $table->string('bank_account_number');
                $table->string('bank_account_holder');
                $table->string('transfer_reference')->nullable();
                $table->date('transfer_date')->nullable();
                $table->string('transfer_proof_path')->nullable();
                $table->text('notes')->nullable();
                $table->text('rejection_reason')->nullable();
                $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('processed_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('artisan_payouts');
    }
};
