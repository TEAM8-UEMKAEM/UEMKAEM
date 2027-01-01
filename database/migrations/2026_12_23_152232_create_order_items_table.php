<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabel order_items sudah dibuat oleh migration main:
        // 2026_12_23_000001_extend_orders_and_create_order_items_table.php
        // Tidak perlu membuat tabel kedua kali.
    }

    public function down(): void
    {
        // Penghapusan tabel menjadi tanggung jawab migration main.
    }
};
