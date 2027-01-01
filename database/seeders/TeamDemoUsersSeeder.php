<?php

namespace Database\Seeders;

use App\Models\Artisan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class TeamDemoUsersSeeder extends Seeder
{
    private const DEMO_PASSWORD = 'password123';

    /**
     * Seeder akun uji lokal (Buyer, Artisan terverifikasi, dan Admin) yang idempoten.
     * Hanya berjalan di environment `local` dan `testing`, tanpa menghapus data eksisting.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('TeamDemoUsersSeeder dilewati karena aplikasi tidak berjalan di environment local/testing.');

            return;
        }

        $now = now();

        // 1. Akun Demo Pembeli (memakai ulang email buyer.dummy@uemkaem.test agar data pesanan/wishlist tidak pecah)
        $buyer = User::updateOrCreate(
            ['email' => 'buyer.dummy@uemkaem.test'],
            [
                'name' => 'Buyer Dummy UEMKAEM',
                'email_verified_at' => $now,
                'password' => Hash::make(self::DEMO_PASSWORD),
            ]
        );
        $this->command?->info("Buyer demo siap: {$buyer->email}");

        // 2. Akun Demo Artisan Terverifikasi (memakai ulang email ni.luh.sari.dummy@uemkaem.test)
        $artisanUser = User::updateOrCreate(
            ['email' => 'ni.luh.sari.dummy@uemkaem.test'],
            [
                'name' => 'Ni Luh Sari',
                'email_verified_at' => $now,
                'password' => Hash::make(self::DEMO_PASSWORD),
            ]
        );

        if (Schema::hasTable('artisans')) {
            $existingArtisan = Artisan::where('user_id', $artisanUser->id)->first();

            if ($existingArtisan) {
                $existingArtisan->update([
                    'is_verified' => true,
                    'verification_status' => 'verified',
                ]);
            } else {
                Artisan::updateOrCreate(
                    ['slug' => 'ni-luh-sari-karangasem'],
                    [
                        'user_id' => $artisanUser->id,
                        'name' => 'Ni Luh Sari',
                        'workshop_name' => 'Sanggar Tenun & Ate Karangasem',
                        'specialty' => 'Tenun Endek & Anyaman Ate',
                        'location' => 'Karangasem, Bali',
                        'story' => 'Melestarikan tenun endek dan anyaman ate Tenganan dengan pewarna alami bersama perajin desa.',
                        'is_verified' => true,
                        'verification_status' => 'verified',
                    ]
                );
            }

            $this->command?->info("Artisan demo terverifikasi siap: {$artisanUser->email}");
        } else {
            $this->command?->warn("User {$artisanUser->email} dibuat, namun tabel `artisans` belum tersedia.");
        }

        // 3. Akun Demo Admin (hanya dibuat jika kolom users.is_admin sudah dimigrasi)
        if (Schema::hasColumn('users', 'is_admin')) {
            $admin = User::updateOrCreate(
                ['email' => 'admin.dummy@uemkaem.test'],
                [
                    'name' => 'Admin Demo UEMKAEM',
                    'email_verified_at' => $now,
                    'password' => Hash::make(self::DEMO_PASSWORD),
                ]
            );
            $admin->forceFill(['is_admin' => true])->save();

            $this->command?->info("Admin demo siap: {$admin->email}");
        } else {
            $this->command?->warn('Admin demo (admin.dummy@uemkaem.test) dilewati karena kolom `users.is_admin` belum ada di DB lokal. Jalankan migrasi 2026_11_17_000007_add_is_admin_to_users_table terlebih dahulu.');
        }
    }
}
