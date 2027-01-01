<?php

namespace Tests\Feature;

use App\Enums\DisputeResolution;
use App\Enums\OrderStatus;
use App\Enums\RevenueShareStatus;
use App\Models\Artisan;
use App\Models\ArtisanRevenueShare;
use App\Models\Dispute;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminDisputeResolutionTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    private function createCompletedOrder(int $amount = 1000000): array
    {
        $buyer = User::factory()->create(['name' => 'Budi Pembeli']);
        $artisanUser = User::factory()->create(['name' => 'Ibu Wiyarni']);
        $artisan = Artisan::create([
            'user_id' => $artisanUser->id,
            'name' => 'Ibu Wiyarni',
            'slug' => 'ibu-wiyarni-' . uniqid(),
            'workshop_name' => 'Batik Giriloyo',
            'is_verified' => true,
            'verification_status' => 'verified',
        ]);

        $order = Order::create([
            'user_id' => $buyer->id,
            'total_amount' => $amount,
            'status' => OrderStatus::PAID,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'artisan_id' => $artisan->id,
            'product_name' => 'Jarit Batik Tulis',
            'quantity' => 1,
            'unit_price' => $amount,
            'subtotal' => $amount,
        ]);

        $order->update(['status' => OrderStatus::COMPLETED]);

        return [$buyer, $artisan, $order->fresh()];
    }

    public function test_non_admin_cannot_access_dispute_or_payment_verification_admin_routes(): void
    {
        $this->get(route('admin.disputes.index'))->assertRedirect('/login');
        $this->get(route('admin.payments.pending'))->assertRedirect('/login');

        $regularUser = User::factory()->create();
        $this->actingAs($regularUser)->get(route('admin.disputes.index'))->assertForbidden();
        $this->actingAs($regularUser)->get(route('admin.payments.pending'))->assertForbidden();
    }

    public function test_pbi28_buyer_submits_dispute_and_pbi42_admin_reviews_evidence_and_resolves_partial_refund(): void
    {
        Storage::fake('local');

        $admin = $this->admin();
        [$buyer, $artisan, $order] = $this->createCompletedOrder(1000000);
        $otherBuyer = User::factory()->create();

        // Pembeli lain tidak boleh mengajukan sengketa untuk pesanan orang lain
        $this->actingAs($otherBuyer)
            ->post(route('buyer.orders.dispute.store', $order->id), [
                'reason' => 'damaged_item',
                'description' => 'Ini bukan pesanan saya namun saya mencoba mengakses.',
                'evidences' => [UploadedFile::fake()->image('fake.jpg')],
            ])
            ->assertForbidden();

        // Pemilik pesanan mengajukan sengketa lewat PBI #28 (PR #8 OrderDisputeController) dengan 2 bukti
        $this->actingAs($buyer)
            ->post(route('buyer.orders.dispute.store', $order->id), [
                'reason' => 'damaged_item',
                'description' => 'Terdapat noda luntur sekitar 3cm pada pinggiran kain batik saat paket dibuka.',
                'evidences' => [
                    UploadedFile::fake()->image('foto-kerusakan-1.jpg'),
                    UploadedFile::fake()->image('foto-kemasan-2.png'),
                ],
            ])
            ->assertRedirect(route('buyer.orders.dispute.show', $order->id));

        $dispute = Dispute::firstOrFail();
        $this->assertSame(Dispute::STATUS_PENDING_REVIEW, $dispute->status);
        $this->assertTrue($dispute->isActive());
        $this->assertCount(2, $dispute->evidenceEntries());
        foreach ($dispute->evidenceEntries() as $entry) {
            Storage::disk('local')->assertExists($entry['path']);
        }

        // Admin meninjau halaman sengketa & mengakses bukti pendukung pada disk local
        $this->actingAs($admin)
            ->get(route('admin.disputes.show', $dispute))
            ->assertOk()
            ->assertSee($dispute->ticket_code)
            ->assertSee('foto-kerusakan-1.jpg');

        $this->actingAs($admin)
            ->get(route('admin.disputes.evidence', ['dispute' => $dispute, 'index' => 0]))
            ->assertOk();

        // Non-admin tidak boleh mengakses endpoint bukti admin
        $this->actingAs($otherBuyer)
            ->get(route('admin.disputes.evidence', ['dispute' => $dispute, 'index' => 0]))
            ->assertForbidden();

        // Admin menandai sedang ditinjau (`pending_review` -> `open`)
        $this->actingAs($admin)
            ->patch(route('admin.disputes.review', $dispute))
            ->assertRedirect(route('admin.disputes.show', $dispute));
        $this->assertSame(Dispute::STATUS_OPEN, $dispute->fresh()->status);

        // Validasi: refund sebagian >= total pesanan ditolak
        $this->actingAs($admin)
            ->post(route('admin.disputes.resolve', $dispute), [
                'resolution' => DisputeResolution::PARTIAL_REFUND->value,
                'refund_amount' => 1000000,
                'resolution_note' => 'Nominal keliru sama dengan total.',
            ])
            ->assertSessionHasErrors('refund_amount');

        // Admin memutuskan refund sebagian Rp 250.000
        $this->actingAs($admin)
            ->post(route('admin.disputes.resolve', $dispute), [
                'resolution' => DisputeResolution::PARTIAL_REFUND->value,
                'refund_amount' => 250000,
                'resolution_note' => 'Bukti menunjukkan kerusakan minor; kompensasi refund sebagian Rp 250.000 disetujui.',
            ])
            ->assertRedirect(route('admin.disputes.show', $dispute));

        $dispute->refresh();
        $order->refresh();

        $this->assertSame(Dispute::STATUS_PARTIAL_REFUND, $dispute->status);
        $this->assertTrue($dispute->isResolved());
        $this->assertEquals(250000.0, (float) $dispute->refund_amount);
        $this->assertSame($admin->id, $dispute->resolved_by);
        $this->assertSame(OrderStatus::PARTIALLY_REFUNDED, $order->status);
        $this->assertEquals(250000.0, $order->refunded_amount);

        // Integrasi PBI #40: bagi hasil artisan otomatis disesuaikan:
        // (1.000.000 - 250.000) = 750.000; fee 10% = 75.000; hak bersih artisan = 675.000
        $share = ArtisanRevenueShare::where('order_id', $order->id)->where('artisan_id', $artisan->id)->firstOrFail();
        $this->assertSame(250000, $share->refund_adjustment);
        $this->assertSame(75000, $share->platform_fee_amount);
        $this->assertSame(675000, $share->net_artisan_amount);
        $this->assertSame(RevenueShareStatus::AVAILABLE, $share->status);

        // Pembeli melihat keputusan & catatan admin pada halaman dispute PBI #28 miliknya
        $this->actingAs($buyer)
            ->get(route('buyer.orders.dispute.show', $order->id))
            ->assertOk()
            ->assertSee('Partial Refund')
            ->assertSee('kompensasi refund sebagian Rp 250.000 disetujui');

        // Audit log & notifikasi pembeli
        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => 'Dispute',
            'auditable_id' => $dispute->id,
            'action' => 'resolved',
            'user_id' => $admin->id,
        ]);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $buyer->id,
        ]);

        // Sengketa yang sudah selesai tidak boleh diputuskan ulang
        $this->actingAs($admin)
            ->post(route('admin.disputes.resolve', $dispute), [
                'resolution' => DisputeResolution::REJECTED->value,
                'resolution_note' => 'Mencoba ubah keputusan.',
            ])
            ->assertSessionHasErrors('status');
    }

    public function test_admin_resolves_dispute_with_full_refund_and_reverses_revenue_share(): void
    {
        $admin = $this->admin();
        [$buyer, $artisan, $order] = $this->createCompletedOrder(800000);

        $dispute = Dispute::create([
            'ticket_code' => 'DSP-2026-0101',
            'order_id' => $order->id,
            'user_id' => $buyer->id,
            'reason' => 'not_as_described',
            'description' => 'Paket berisi produk berbeda dari yang dipesan.',
            'status' => Dispute::STATUS_PENDING_REVIEW,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.disputes.resolve', $dispute), [
                'resolution' => DisputeResolution::FULL_REFUND->value,
                'resolution_note' => 'Bukti unboxing valid, refund penuh diberikan kepada pembeli.',
            ])
            ->assertRedirect(route('admin.disputes.show', $dispute));

        $dispute->refresh();
        $order->refresh();
        $share = ArtisanRevenueShare::where('order_id', $order->id)->where('artisan_id', $artisan->id)->firstOrFail();

        $this->assertSame(Dispute::STATUS_FULL_REFUND, $dispute->status);
        $this->assertEquals(800000.0, (float) $dispute->refund_amount);
        $this->assertSame(OrderStatus::REFUNDED, $order->status);
        $this->assertSame(800000, $share->refund_adjustment);
        $this->assertSame(0, $share->platform_fee_amount);
        $this->assertSame(0, $share->net_artisan_amount);
        $this->assertSame(RevenueShareStatus::REVERSED, $share->status);
    }

    public function test_admin_rejects_dispute_and_preserves_order_and_artisan_revenue_share(): void
    {
        $admin = $this->admin();
        [$buyer, $artisan, $order] = $this->createCompletedOrder(600000);

        $dispute = Dispute::create([
            'ticket_code' => 'DSP-2026-0102',
            'order_id' => $order->id,
            'user_id' => $buyer->id,
            'reason' => 'other',
            'description' => 'Pembeli ingin membatalkan setelah barang sesuai deskripsi.',
            'status' => Dispute::STATUS_PENDING_REVIEW,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.disputes.resolve', $dispute), [
                'resolution' => DisputeResolution::REJECTED->value,
                'resolution_note' => 'Barang sesuai spesifikasi dan tidak ditemukan cacat pada bukti.',
            ])
            ->assertRedirect(route('admin.disputes.show', $dispute));

        $dispute->refresh();
        $order->refresh();
        $share = ArtisanRevenueShare::where('order_id', $order->id)->where('artisan_id', $artisan->id)->firstOrFail();

        $this->assertSame(Dispute::STATUS_REJECTED, $dispute->status);
        $this->assertEquals(0.0, (float) $dispute->refund_amount);
        $this->assertSame(OrderStatus::COMPLETED, $order->status);
        $this->assertSame(0, $share->refund_adjustment);
        $this->assertSame(540000, $share->net_artisan_amount);
        $this->assertSame(RevenueShareStatus::AVAILABLE, $share->status);
    }

    public function test_completed_or_disputed_order_cannot_accept_new_payment_upload(): void
    {
        Storage::fake('public');
        [$buyer, , $order] = $this->createCompletedOrder(500000);

        $this->actingAs($buyer)
            ->post(route('buyer.orders.payment.store', $order), [
                'payment_proof' => UploadedFile::fake()->image('late-proof.jpg'),
            ])
            ->assertStatus(400);

        $this->assertSame(OrderStatus::COMPLETED, $order->fresh()->status);
    }
}
