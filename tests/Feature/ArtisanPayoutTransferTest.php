<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PayoutStatus;
use App\Enums\RevenueShareStatus;
use App\Models\Artisan;
use App\Models\ArtisanPayout;
use App\Models\ArtisanRevenueShare;
use App\Models\Dispute;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ArtisanPayoutTransferTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    private function setupArtisanWithAvailableShare(int $grossAmount = 500000): array
    {
        $artisanUser = User::factory()->create(['name' => 'Pak Slamet']);
        $artisan = Artisan::create([
            'user_id' => $artisanUser->id,
            'name' => 'Pak Slamet',
            'slug' => 'pak-slamet',
            'workshop_name' => 'Gerabah Kasongan',
            'is_verified' => true,
            'verification_status' => 'verified',
        ]);

        $buyer = User::factory()->create();
        $order = Order::create([
            'user_id' => $buyer->id,
            'total_amount' => $grossAmount,
            'status' => OrderStatus::PAID,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'artisan_id' => $artisan->id,
            'product_name' => 'Teko Gerabah',
            'quantity' => 1,
            'unit_price' => $grossAmount,
            'subtotal' => $grossAmount,
        ]);

        // Selesaikan pesanan -> bagi hasil otomatis Rp 450.000 (fee 10%)
        $order->update(['status' => OrderStatus::COMPLETED]);
        $share = ArtisanRevenueShare::where('order_id', $order->id)->firstOrFail();

        return [$artisan, $artisanUser, $order, $share];
    }

    public function test_guest_and_non_admin_cannot_access_admin_payout_routes(): void
    {
        $this->get(route('admin.payouts.index'))->assertRedirect('/login');

        $user = User::factory()->create();
        $this->actingAs($user)->get(route('admin.payouts.index'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.payouts.store'), [])->assertForbidden();
    }

    public function test_artisan_requests_payout_and_admin_records_bank_transfer_with_proof(): void
    {
        Storage::fake('public');

        $admin = $this->admin();
        [$artisan, $artisanUser, $order, $share] = $this->setupArtisanWithAvailableShare(500000);

        // 1. Artisan mengajukan pencairan saldo tersedia
        $this->actingAs($artisanUser)
            ->post(route('artisan.payouts.store'), [
                'bank_name' => 'BRI',
                'bank_account_number' => '1234-01-000999-50-1',
                'bank_account_holder' => 'Slamet Raharjo',
                'notes' => 'Pencairan hasil penjualan bulan ini',
            ])
            ->assertRedirect(route('artisan.earnings.index'));

        $payout = ArtisanPayout::firstOrFail();
        $this->assertSame(450000, $payout->amount);
        $this->assertSame(PayoutStatus::PENDING, $payout->status);
        $this->assertSame(RevenueShareStatus::RESERVED, $share->fresh()->status);

        // 2. Admin mencatat detail transfer bank & mengunggah bukti transfer
        $proof = UploadedFile::fake()->image('bukti-transfer-bri.jpg');

        $this->actingAs($admin)
            ->post(route('admin.payouts.transfer', $payout), [
                'bank_name' => 'BRI',
                'bank_account_number' => '1234-01-000999-50-1',
                'bank_account_holder' => 'Slamet Raharjo',
                'transfer_reference' => 'TRF-BRI-20261223-001',
                'transfer_date' => now()->toDateString(),
                'transfer_proof' => $proof,
                'notes' => 'Transfer berhasil via BI-FAST',
            ])
            ->assertRedirect(route('admin.payouts.show', $payout));

        $payout->refresh();
        $this->assertSame(PayoutStatus::PAID, $payout->status);
        $this->assertSame('TRF-BRI-20261223-001', $payout->transfer_reference);
        $this->assertSame($admin->id, $payout->processed_by);
        $this->assertNotNull($payout->processed_at);
        $this->assertNotNull($payout->transfer_proof_path);
        Storage::disk('public')->assertExists($payout->transfer_proof_path);

        // Bagi hasil terkait berubah menjadi PAID
        $this->assertSame(RevenueShareStatus::PAID, $share->fresh()->status);

        // Audit log & notifikasi artisan tercatat
        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => 'ArtisanPayout',
            'auditable_id' => $payout->id,
            'action' => 'disbursed',
            'user_id' => $admin->id,
        ]);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $artisanUser->id,
        ]);

        // Tidak boleh diproses ulang setelah PAID
        $this->actingAs($admin)
            ->post(route('admin.payouts.transfer', $payout), [
                'bank_name' => 'BRI',
                'bank_account_number' => '1234-01-000999-50-1',
                'bank_account_holder' => 'Slamet Raharjo',
                'transfer_reference' => 'TRF-DUPLICATE',
                'transfer_date' => now()->toDateString(),
                'transfer_proof' => UploadedFile::fake()->image('dup.png'),
            ])
            ->assertSessionHasErrors('status');
    }

    public function test_transfer_validation_requires_proof_and_valid_date(): void
    {
        $admin = $this->admin();
        [$artisan] = $this->setupArtisanWithAvailableShare(300000);

        $this->actingAs($admin)->post(route('admin.payouts.store'), [
            'artisan_id' => $artisan->id,
            'bank_name' => 'BCA',
            'bank_account_number' => '9876543210',
            'bank_account_holder' => 'Pak Slamet',
        ])->assertRedirect();

        $payout = ArtisanPayout::firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.payouts.transfer', $payout), [
                'bank_name' => 'BCA',
                'bank_account_number' => '9876543210',
                'bank_account_holder' => 'Pak Slamet',
                'transfer_reference' => '',
                'transfer_date' => now()->addDays(2)->toDateString(),
            ])
            ->assertSessionHasErrors(['transfer_reference', 'transfer_date', 'transfer_proof']);

        $this->assertSame(PayoutStatus::PENDING, $payout->fresh()->status);
    }

    public function test_admin_can_reject_payout_and_release_reserved_revenue_shares(): void
    {
        $admin = $this->admin();
        [$artisan, , , $share] = $this->setupArtisanWithAvailableShare(400000);

        $this->actingAs($admin)->post(route('admin.payouts.store'), [
            'artisan_id' => $artisan->id,
            'bank_name' => 'Mandiri',
            'bank_account_number' => '111222333',
            'bank_account_holder' => 'Pak Slamet',
        ])->assertRedirect();

        $payout = ArtisanPayout::firstOrFail();
        $this->assertSame(RevenueShareStatus::RESERVED, $share->fresh()->status);

        $this->actingAs($admin)
            ->post(route('admin.payouts.reject', $payout), [
                'rejection_reason' => 'Nomor rekening tidak ditemukan di sistem bank.',
            ])
            ->assertRedirect(route('admin.payouts.show', $payout));

        $this->assertSame(PayoutStatus::REJECTED, $payout->fresh()->status);
        $this->assertSame(RevenueShareStatus::AVAILABLE, $share->fresh()->status);
        $this->assertNull($share->fresh()->payout_id);
    }

    public function test_payout_cannot_be_disbursed_when_linked_order_has_active_dispute(): void
    {
        Storage::fake('public');

        $admin = $this->admin();
        [$artisan, , $order] = $this->setupArtisanWithAvailableShare(500000);

        $this->actingAs($admin)->post(route('admin.payouts.store'), [
            'artisan_id' => $artisan->id,
            'bank_name' => 'BNI',
            'bank_account_number' => '555666777',
            'bank_account_holder' => 'Pak Slamet',
        ])->assertRedirect();

        $payout = ArtisanPayout::firstOrFail();

        // Pembeli membuka sengketa aktif (skema PBI #28 PR #8) pada pesanan yang sama
        Dispute::create([
            'ticket_code' => 'DSP-2026-0001',
            'order_id' => $order->id,
            'user_id' => $order->user_id,
            'reason' => 'damaged_item',
            'description' => 'Teko diterima dalam kondisi retak pada pegangan.',
            'status' => Dispute::STATUS_PENDING_REVIEW,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.payouts.transfer', $payout), [
                'bank_name' => 'BNI',
                'bank_account_number' => '555666777',
                'bank_account_holder' => 'Pak Slamet',
                'transfer_reference' => 'TRF-BLOCKED',
                'transfer_date' => now()->toDateString(),
                'transfer_proof' => UploadedFile::fake()->image('proof.jpg'),
            ])
            ->assertSessionHasErrors('status');

        $this->assertSame(PayoutStatus::PENDING, $payout->fresh()->status);
    }
}
