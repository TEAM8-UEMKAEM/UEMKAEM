<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Migrasi tabel `disputes` untuk PBI #28 (Submit Dispute oleh Buyer)
     * dan siap dihubungkan dengan resolusi Admin (PBI #42).
     *
     * Nilai status yang disiapkan:
     * - pending_review / open : menunggu tinjauan admin (aktif)
     * - full_refund           : disetujui pengembalian dana penuh (PBI #42)
     * - partial_refund        : disetujui pengembalian dana sebagian (PBI #42)
     * - rejected              : pengajuan sengketa ditolak admin (PBI #42)
     */
    public function up(): void
    {
        if (! Schema::hasTable('disputes')) {
            Schema::create('disputes', function (Blueprint $table) {
                $table->id();
                $table->string('ticket_code', 40)->unique();
                $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('reason', 80);
                $table->text('description');
                $table->string('evidence_path')->nullable();
                $table->json('evidence_paths')->nullable();
                $table->string('status', 40)->default('pending_review')->index();
                $table->text('resolution_note')->nullable();
                $table->decimal('refund_amount', 12, 2)->nullable();
                $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();

                $table->index(['order_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('disputes');
    }
};
