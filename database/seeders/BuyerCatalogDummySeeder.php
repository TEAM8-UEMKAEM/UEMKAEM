<?php

namespace Database\Seeders;

use App\Models\Artisan;
use App\Models\Category;
use App\Models\FairPrice;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Region;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Seeder mandiri dan idempoten untuk data dummy katalog buyer (Sprint 1: PBI #22–#25).
 *
 * Mencakup:
 * - Master wilayah (4 wilayah)
 * - Master kategori kriya (5 kategori)
 * - Master material (11 material, bila tabel `materials` tersedia di DB)
 * - Aturan panduan fair-price tingkat kategori (cakupan Rp 95.000–Rp 1.450.000)
 * - 8 akun user & profil artisan terverifikasi (email *.dummy@uemkaem.test)
 * - 1 akun buyer dummy untuk uji fitur wishlist (buyer.dummy@uemkaem.test)
 * - 16 produk kriya dummy berstatus `published` beserta panduan fair-price per produk
 */
class BuyerCatalogDummySeeder extends Seeder
{
    private const DUMMY_PASSWORD = 'password123';

    public function run(): void
    {
        $regionIds = $this->seedRegions();
        $categoryIds = $this->seedCategories();
        $materialIds = $this->seedMaterials();
        $this->seedFairPriceRules($categoryIds);
        $artisans = $this->seedArtisans($regionIds);
        $this->seedBuyerAccount();
        $this->seedProducts($regionIds, $categoryIds, $materialIds, $artisans);
    }

    /**
     * 1. Seed 4 wilayah utama (reuse ID jika sudah ada di DB).
     *
     * Catatan skema: tabel `regions` memakai kolom `name`, `slug`, `province`, `description`
     * tanpa pemisahan wajib antara NTT dan NTB, sehingga `NTT dan NTB` dapat disimpan sebagai 1 record.
     *
     * @return array<string, int> Peta [slug => id]
     */
    private function seedRegions(): array
    {
        $regions = [
            [
                'name' => 'Bali',
                'slug' => 'bali',
                'province' => 'Bali',
                'description' => 'Sentra tenun tradisional, anyaman ate, ukiran kayu, dan kerajinan perak Bali.',
            ],
            [
                'name' => 'NTT dan NTB',
                'slug' => 'ntt-dan-ntb',
                'province' => 'Nusa Tenggara Timur & Nusa Tenggara Barat',
                'description' => 'Sentra tenun ikat pewarna alam Sumba, anyaman lontar, serta gerabah dan ketak Lombok.',
            ],
            [
                'name' => 'Kalimantan',
                'slug' => 'kalimantan',
                'province' => 'Kalimantan',
                'description' => 'Sentra tenun serat doyo, anyaman rotan Dayak, purun, dan kerajinan manik khas Borneo.',
            ],
            [
                'name' => 'Sumatera',
                'slug' => 'sumatera',
                'province' => 'Sumatera',
                'description' => 'Sentra wastra songket Palembang, ulos Batak, serta pahatan kayu tradisi Sumatera.',
            ],
        ];

        $regionIds = [];

        foreach ($regions as $item) {
            $existing = Region::where('slug', $item['slug'])
                ->orWhereRaw('LOWER(name) = ?', [Str::lower($item['name'])])
                ->first();

            if ($existing) {
                $existing->fill([
                    'province' => $existing->province ?: $item['province'],
                    'description' => $existing->description ?: $item['description'],
                ])->save();

                $regionIds[$item['slug']] = $existing->id;
            } else {
                $created = Region::create($item);
                $regionIds[$item['slug']] = $created->id;
            }
        }

        return $regionIds;
    }

    /**
     * 2. Seed 5 kategori kriya (reuse ID jika sudah ada di DB).
     *
     * @return array<string, int> Peta [slug => id]
     */
    private function seedCategories(): array
    {
        $hasIsActive = Schema::hasColumn('categories', 'is_active');

        $categories = [
            [
                'name' => 'Tenun & Tekstil',
                'slug' => 'tenun-tekstil',
                'tagline' => 'Wastra & Tenun Nusantara',
                'description' => 'Kain tenun ikat, songket, ulos, dan tekstil tradisi dengan serat serta pewarna alami.',
                'badge' => 'Wastra Tradisi',
                'group' => 'Tekstil',
                'regions' => 'Bali, NTT & NTB, Kalimantan, Sumatera',
                'tags' => 'tenun ikat, songket, ulos, pewarna alami',
            ],
            [
                'name' => 'Anyaman',
                'slug' => 'anyaman',
                'tagline' => 'Anyaman Serat Alam',
                'description' => 'Produk anyaman tangan dari rumput ate, rotan, daun lontar, dan daun pandan lestari.',
                'badge' => 'Serat Lestari',
                'group' => 'Anyaman',
                'regions' => 'Bali, NTT & NTB, Kalimantan',
                'tags' => 'rotan, rumput ate, lontar, pandan',
            ],
            [
                'name' => 'Ukiran Kayu',
                'slug' => 'ukiran-kayu',
                'tagline' => 'Seni Pahat & Ukir Kayu',
                'description' => 'Karya ukir dan pahat kayu jati serta kayu lokal legal dengan motif etnik Nusantara.',
                'badge' => 'Kayu Legal',
                'group' => 'Kayu',
                'regions' => 'Bali, Sumatera',
                'tags' => 'kayu jati, pahat tangan, motif etnik',
            ],
            [
                'name' => 'Perhiasan & Perak',
                'slug' => 'perhiasan-perak',
                'tagline' => 'Kriya Perak & Manik Etnik',
                'description' => 'Perhiasan tempa perak halus dan aksesoris manik kaca buatan tangan perajin daerah.',
                'badge' => 'Tempa Tangan',
                'group' => 'Logam & Perhiasan',
                'regions' => 'Bali, Kalimantan',
                'tags' => 'perak, manik kaca, aksesoris etnik',
            ],
            [
                'name' => 'Gerabah & Tembikar',
                'slug' => 'gerabah-tembikar',
                'tagline' => 'Gerabah Tanah Liat Tradisi',
                'description' => 'Wadah dan dekorasi gerabah tanah liat yang dibentuk serta dibakar secara tradisional.',
                'badge' => 'Bakar Tradisi',
                'group' => 'Keramik & Tanah',
                'regions' => 'NTT & NTB',
                'tags' => 'tanah liat, tembikar, gerabah alami',
            ],
        ];

        $categoryIds = [];

        foreach ($categories as $item) {
            $existing = Category::where('slug', $item['slug'])
                ->orWhereRaw('LOWER(name) = ?', [Str::lower($item['name'])])
                ->first();

            if ($existing) {
                $updates = [];
                foreach (['tagline', 'description', 'badge', 'group', 'regions', 'tags'] as $col) {
                    if (empty($existing->{$col}) && Schema::hasColumn('categories', $col)) {
                        $updates[$col] = $item[$col];
                    }
                }
                if ($hasIsActive) {
                    $updates['is_active'] = true;
                }
                if (! empty($updates)) {
                    DB::table('categories')->where('id', $existing->id)->update(
                        array_merge($updates, ['updated_at' => now()])
                    );
                }

                $categoryIds[$item['slug']] = $existing->id;
            } else {
                $payload = [
                    'name' => $item['name'],
                    'slug' => $item['slug'],
                    'tagline' => $item['tagline'],
                    'description' => $item['description'],
                ];

                foreach (['badge', 'group', 'regions', 'tags'] as $col) {
                    if (Schema::hasColumn('categories', $col)) {
                        $payload[$col] = $item[$col];
                    }
                }

                if ($hasIsActive) {
                    $payload['is_active'] = true;
                }

                $payload['created_at'] = now();
                $payload['updated_at'] = now();

                $categoryIds[$item['slug']] = (int) DB::table('categories')->insertGetId($payload);
            }
        }

        return $categoryIds;
    }

    /**
     * 3. Seed 11 master material (reuse ID jika sudah ada di DB).
     *
     * Menggunakan Query Builder dengan guard `Schema::hasTable('materials')` karena
     * belum ada model `Material` di branch ini.
     *
     * @return array<string, int> Peta [slug => id]
     */
    private function seedMaterials(): array
    {
        if (! Schema::hasTable('materials')) {
            return [];
        }

        $hasUnit = Schema::hasColumn('materials', 'unit');
        $hasIsActive = Schema::hasColumn('materials', 'is_active');
        $hasDescription = Schema::hasColumn('materials', 'description');

        $materials = [
            ['name' => 'Katun', 'unit' => 'meter', 'description' => 'Benang katun pintal untuk kain tenun tradisional.'],
            ['name' => 'Sutra', 'unit' => 'meter', 'description' => 'Benang sutra alam berkualitas tinggi untuk wastra songket dan tenun.'],
            ['name' => 'Rumput Ate', 'unit' => 'ikat', 'description' => 'Serat tanaman ate khas Bali yang kuat untuk anyaman halus.'],
            ['name' => 'Daun Lontar', 'unit' => 'lembar', 'description' => 'Serat daun lontar kering khas Nusa Tenggara untuk wadah dan anyaman.'],
            ['name' => 'Daun Pandan', 'unit' => 'lembar', 'description' => 'Helai daun pandan olahan alami untuk tikar, tas, dan keranjang.'],
            ['name' => 'Rotan', 'unit' => 'batang', 'description' => 'Rotan hutan lestari khas Kalimantan untuk anyaman tahan lama.'],
            ['name' => 'Serat Doyo', 'unit' => 'ikat', 'description' => 'Serat daun doyo khas Kutai Barat untuk tenun Ulap Doyo.'],
            ['name' => 'Kayu Jati', 'unit' => 'batang', 'description' => 'Kayu jati legal pilihan dengan serat padat untuk ukiran dan pahatan.'],
            ['name' => 'Perak', 'unit' => 'gram', 'description' => 'Logam perak murni untuk perhiasan tempa dan ukiran filigree.'],
            ['name' => 'Tanah Liat', 'unit' => 'kg', 'description' => 'Lempung tanah liat alami untuk pembentukan gerabah dan tembikar.'],
            ['name' => 'Manik Kaca', 'unit' => 'gram', 'description' => 'Manik-manik kaca warna-warni untuk sulam dan aksesoris etnik.'],
        ];

        $materialIds = [];

        foreach ($materials as $item) {
            $slug = Str::slug($item['name']);
            $existing = DB::table('materials')
                ->where('slug', $slug)
                ->orWhereRaw('LOWER(name) = ?', [Str::lower($item['name'])])
                ->first();

            if ($existing) {
                $updates = [];
                if ($hasDescription && empty($existing->description)) {
                    $updates['description'] = $item['description'];
                }
                if ($hasUnit && empty($existing->unit)) {
                    $updates['unit'] = $item['unit'];
                }
                if ($hasIsActive) {
                    $updates['is_active'] = true;
                }
                if (! empty($updates)) {
                    $updates['updated_at'] = now();
                    DB::table('materials')->where('id', $existing->id)->update($updates);
                }

                $materialIds[$slug] = (int) $existing->id;
            } else {
                $payload = [
                    'name' => $item['name'],
                    'slug' => $slug,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                if ($hasDescription) {
                    $payload['description'] = $item['description'];
                }
                if ($hasUnit) {
                    $payload['unit'] = $item['unit'];
                }
                if ($hasIsActive) {
                    $payload['is_active'] = true;
                }

                $materialIds[$slug] = (int) DB::table('materials')->insertGetId($payload);
            }
        }

        return $materialIds;
    }

    /**
     * 4. Seed aturan panduan fair-price tingkat kategori (`fair_prices`, product_id = null).
     *
     * Rentang keseluruhan mencakup harga Rp 95.000 hingga Rp 1.450.000 sebagai acuan
     * verifikasi harga adil (PBI #24) dan dasar pembuatan fair-price per produk di tahap berikutnya.
     *
     * @param  array<string, int>  $categoryIds
     */
    private function seedFairPriceRules(array $categoryIds): void
    {
        if (! Schema::hasTable('fair_prices')) {
            return;
        }

        $rules = [
            'tenun-tekstil' => [
                'min_price' => 250000,
                'max_price' => 1450000,
                'recommended_price' => 850000,
                'material_cost' => 220000,
                'labor_cost' => 545000,
                'artisan_share_percent' => 90,
                'notes' => 'Rentang harga adil untuk kain tenun ikat, songket, ulos, dan wastra pewarna alami dengan pengerjaan tangan 2–8 minggu.',
            ],
            'anyaman' => [
                'min_price' => 95000,
                'max_price' => 550000,
                'recommended_price' => 260000,
                'material_cost' => 65000,
                'labor_cost' => 169000,
                'artisan_share_percent' => 90,
                'notes' => 'Rentang harga adil untuk kriya anyaman rumput ate, rotan, daun lontar, dan pandan dengan bahan panen lestari.',
            ],
            'ukiran-kayu' => [
                'min_price' => 180000,
                'max_price' => 1350000,
                'recommended_price' => 650000,
                'material_cost' => 175000,
                'labor_cost' => 410000,
                'artisan_share_percent' => 90,
                'notes' => 'Rentang harga adil untuk ukiran dan pahatan kayu jati legal dengan detail pahat manual perajin daerah.',
            ],
            'perhiasan-perak' => [
                'min_price' => 150000,
                'max_price' => 1250000,
                'recommended_price' => 550000,
                'material_cost' => 165000,
                'labor_cost' => 330000,
                'artisan_share_percent' => 90,
                'notes' => 'Rentang harga adil untuk perhiasan perak tempa tangan dan aksesoris manik kaca autentik.',
            ],
            'gerabah-tembikar' => [
                'min_price' => 95000,
                'max_price' => 480000,
                'recommended_price' => 220000,
                'material_cost' => 55000,
                'labor_cost' => 143000,
                'artisan_share_percent' => 90,
                'notes' => 'Rentang harga adil untuk gerabah dan tembikar tanah liat pembakaran tradisional termasuk pengemasan aman.',
            ],
        ];

        foreach ($rules as $categorySlug => $rule) {
            $categoryId = $categoryIds[$categorySlug] ?? null;
            if (! $categoryId) {
                continue;
            }

            FairPrice::updateOrCreate(
                [
                    'product_id' => null,
                    'category_id' => $categoryId,
                    'region_id' => null,
                ],
                array_merge($rule, ['is_verified' => true])
            );
        }
    }

    /**
     * 5. Seed 8 akun user & profil artisan terverifikasi.
     *
     * Catatan skema: kolom cerita pengrajin pada tabel `artisans` bernama `story`
     * (dibaca langsung oleh `buyer/products/show.blade.php`).
     * Menggunakan Query Builder untuk tabel `users` agar tetap aman dan idempoten.
     *
     * @param  array<string, int>  $regionIds
     * @return array<string, array{id: int, name: string, location: string, workshop_name: string}> Peta [artisan_slug => detail]
     */
    private function seedArtisans(array $regionIds): array
    {
        $hasUserRole = Schema::hasColumn('users', 'role');
        $hasCraftStoryCol = Schema::hasColumn('artisans', 'craft_story');

        $artisans = [
            [
                'region_slug' => 'bali',
                'name' => 'Ni Luh Sari',
                'email' => 'ni.luh.sari.dummy@uemkaem.test',
                'location' => 'Karangasem, Bali',
                'workshop_name' => 'Sanggar Tenun & Ate Karangasem',
                'specialty' => 'Tenun Tradisional & Anyaman Rumput Ate',
                'story' => 'Ni Luh Sari menekuni tenun tradisional dan anyaman rumput ate di Karangasem sejak usia remaja. Bersama kelompok ibu-ibu desa, ia menjaga teknik pengeringan serat alami dan pewarnaan nabati agar setiap karya tahan lama dan menghidupi keluarga perajin.',
            ],
            [
                'region_slug' => 'bali',
                'name' => 'I Wayan Darma',
                'email' => 'i.wayan.darma.dummy@uemkaem.test',
                'location' => 'Gianyar, Bali',
                'workshop_name' => 'Sanggar Pahat & Perak Gianyar',
                'specialty' => 'Ukiran Kayu & Perhiasan Perak',
                'story' => 'I Wayan Darma mewarisi keahlian memahat kayu dan menempa perak halus khas Gianyar dari generasi ketiga keluarganya. Setiap detail motif flora dan filosofi Bali dikerjakan penuh dengan tangan tanpa cetakan mesin massal.',
            ],
            [
                'region_slug' => 'ntt-dan-ntb',
                'name' => 'Maria Rambu',
                'email' => 'maria.rambu.dummy@uemkaem.test',
                'location' => 'Sumba Timur, NTT',
                'workshop_name' => 'Kelompok Tenun Ikat Prailiu',
                'specialty' => 'Tenun Ikat Pewarna Akar Alami',
                'story' => 'Maria Rambu memimpin kelompok penenun perempuan di Sumba Timur yang mengolah kapas pintal serta pewarna akar mengkudu dan daun nila. Satu lembar kain tenun ikat dapat memakan waktu hingga dua bulan demi mempertahankan pakem motif leluhur.',
            ],
            [
                'region_slug' => 'ntt-dan-ntb',
                'name' => 'Lalu Rahman',
                'email' => 'lalu.rahman.dummy@uemkaem.test',
                'location' => 'Lombok Tengah, NTB',
                'workshop_name' => 'Sentra Gerabah & Anyaman Sasak',
                'specialty' => 'Gerabah Tanah Liat & Anyaman Serat',
                'story' => 'Lalu Rahman mengembangkan kriya gerabah tanah liat dan anyaman daun lontar khas Lombok Tengah bersama para pemuda desa. Teknik pembakaran tradisional menggunakan jerami menghasilkan tekstur terakota hangat yang autentik.',
            ],
            [
                'region_slug' => 'kalimantan',
                'name' => 'Yohana Lawai',
                'email' => 'yohana.lawai.dummy@uemkaem.test',
                'location' => 'Kutai Barat, Kalimantan Timur',
                'workshop_name' => 'Sanggar Ulap Doyo & Rotan Dayak',
                'specialty' => 'Tenun Serat Doyo & Anyaman Rotan',
                'story' => 'Yohana Lawai adalah pengrajin Dayak Benuaq di Kutai Barat yang melestarikan tenun serat daun doyo dan anyaman rotan bermotif alam hutan Kalimantan. Seluruh bahan dipanen secara bijak dari kebun komunal desa.',
            ],
            [
                'region_slug' => 'kalimantan',
                'name' => 'Hendra Saputra',
                'email' => 'hendra.saputra.dummy@uemkaem.test',
                'location' => 'Banjarmasin, Kalimantan Selatan',
                'workshop_name' => 'Bengkel Kriya Manik & Anyaman Borneo',
                'specialty' => 'Anyaman Pandan & Perhiasan Manik Kaca',
                'story' => 'Hendra Saputra merangkai manik kaca tradisional dan anyaman daun pandan di Banjarmasin dengan memadukan corak klasik Banjar dan fungsi modern. Ia rutin melatih perajin muda lokal agar tradisi kriya sungai tetap lestari.',
            ],
            [
                'region_slug' => 'sumatera',
                'name' => 'Siti Rahma',
                'email' => 'siti.rahma.dummy@uemkaem.test',
                'location' => 'Palembang, Sumatera Selatan',
                'workshop_name' => 'Rumah Songket Sutra Musi',
                'specialty' => 'Tenun Songket Sutra Palembang',
                'story' => 'Siti Rahma menenun kain songket berbahan benang sutra dan katun halus di tepian Sungai Musi, Palembang. Setiap motif tradisional ditenun dengan alat tenun gedogan demi menjaga kehalusan dan nilai budaya wastra Sumatera Selatan.',
            ],
            [
                'region_slug' => 'sumatera',
                'name' => 'Hotman Siregar',
                'email' => 'hotman.siregar.dummy@uemkaem.test',
                'location' => 'Toba, Sumatera Utara',
                'workshop_name' => 'Galeri Ulos & Ukir Gorga Toba',
                'specialty' => 'Tenun Ulos & Ukiran Kayu Jati',
                'story' => 'Hotman Siregar mendedikasikan sanggarnya di kawasan Danau Toba untuk melestarikan seni ukir gorga kayu jati serta tenun ulos Batak. Karya sanggarnya menjadi sumber penghidupan bermartabat bagi belasan keluarga perajin sekitar.',
            ],
        ];

        $artisanIds = [];
        $now = now();

        foreach ($artisans as $item) {
            $user = DB::table('users')->where('email', $item['email'])->first();

            if ($user) {
                $userUpdates = [
                    'name' => $item['name'],
                    'email_verified_at' => $user->email_verified_at ?? $now,
                    'updated_at' => $now,
                ];
                if ($hasUserRole && empty($user->role)) {
                    $userUpdates['role'] = 'artisan';
                }
                DB::table('users')->where('id', $user->id)->update($userUpdates);
                $userId = (int) $user->id;
            } else {
                $userPayload = [
                    'name' => $item['name'],
                    'email' => $item['email'],
                    'email_verified_at' => $now,
                    'password' => Hash::make(self::DUMMY_PASSWORD),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                if ($hasUserRole) {
                    $userPayload['role'] = 'artisan';
                }
                $userId = (int) DB::table('users')->insertGetId($userPayload);
            }

            $artisanSlug = Str::slug($item['name']);
            $artisanAttributes = [
                'user_id' => $userId,
                'region_id' => $regionIds[$item['region_slug']] ?? null,
                'name' => $item['name'],
                'workshop_name' => $item['workshop_name'],
                'specialty' => $item['specialty'],
                'story' => $item['story'],
                'location' => $item['location'],
                'is_verified' => true,
                'verification_status' => 'verified',
            ];

            if ($hasCraftStoryCol) {
                $artisanAttributes['craft_story'] = $item['story'];
            }

            $artisan = Artisan::updateOrCreate(
                ['slug' => $artisanSlug],
                $artisanAttributes
            );

            $artisanIds[$artisanSlug] = [
                'id' => $artisan->id,
                'name' => $artisan->name,
                'location' => $item['location'],
                'workshop_name' => $item['workshop_name'],
            ];
        }

        return $artisanIds;
    }

    /**
     * 5b. Seed 1 akun buyer dummy khusus untuk pengujian fitur wishlist (PBI #25).
     */
    private function seedBuyerAccount(): int
    {
        $hasUserRole = Schema::hasColumn('users', 'role');
        $now = now();
        $email = 'buyer.dummy@uemkaem.test';

        $existing = DB::table('users')->where('email', $email)->first();

        if ($existing) {
            $updates = [
                'name' => 'Buyer Dummy UEMKAEM',
                'email_verified_at' => $existing->email_verified_at ?? $now,
                'updated_at' => $now,
            ];
            if ($hasUserRole && empty($existing->role)) {
                $updates['role'] = 'buyer';
            }
            DB::table('users')->where('id', $existing->id)->update($updates);

            return (int) $existing->id;
        }

        $payload = [
            'name' => 'Buyer Dummy UEMKAEM',
            'email' => $email,
            'email_verified_at' => $now,
            'password' => Hash::make(self::DUMMY_PASSWORD),
            'created_at' => $now,
            'updated_at' => $now,
        ];

        if ($hasUserRole) {
            $payload['role'] = 'buyer';
        }

        return (int) DB::table('users')->insertGetId($payload);
    }

    /**
     * 6. Seed 16 produk kriya dummy (idempoten, status `published`, stok > 0),
     *    4 slide gambar lokal berbeda per produk (`product_images`), serta panduan `fair_prices` per produk.
     *
     * @param  array<string, int>  $regionIds
     * @param  array<string, int>  $categoryIds
     * @param  array<string, int>  $materialIds
     * @param  array<string, array{id: int, name: string, location: string, workshop_name: string}>  $artisans
     */
    private function seedProducts(
        array $regionIds,
        array $categoryIds,
        array $materialIds,
        array $artisans
    ): void {
        $hasMaterialIdCol = Schema::hasColumn('products', 'material_id');
        $hasIsActiveCol = Schema::hasColumn('products', 'is_active');
        $hasFairPricesTable = Schema::hasTable('fair_prices');
        $hasProductImagesTable = Schema::hasTable('product_images');

        $regionNames = [
            'bali' => 'Bali',
            'ntt-dan-ntb' => 'NTT dan NTB',
            'kalimantan' => 'Kalimantan',
            'sumatera' => 'Sumatera',
        ];

        $categoryNames = [
            'tenun-tekstil' => 'Tenun & Tekstil',
            'anyaman' => 'Anyaman',
            'ukiran-kayu' => 'Ukiran Kayu',
            'perhiasan-perak' => 'Perhiasan & Perak',
            'gerabah-tembikar' => 'Gerabah & Tembikar',
        ];

        $materialMeta = [
            'katun' => ['Katun', 'Benang katun pintal lembut dan adem di kulit'],
            'sutra' => ['Sutra', 'Benang sutra alam berkilau halus kualitas wastra'],
            'rumput-ate' => ['Rumput Ate', 'Serat tanaman ate kering diasapi sabut kelapa'],
            'daun-lontar' => ['Daun Lontar', 'Helai daun lontar kering lentur & tahan lama'],
            'daun-pandan' => ['Daun Pandan', 'Anyaman daun pandan olahan alami ramah lingkungan'],
            'rotan' => ['Rotan', 'Rotan hutan lestari Kalimantan yang kokoh & ringan'],
            'serat-doyo' => ['Serat Doyo', 'Serat daun doyo organik langka khas Kutai'],
            'kayu-jati' => ['Kayu Jati', 'Kayu jati legal pilihan berserat padat & awet'],
            'perak' => ['Perak', 'Logam perak murni tempaan tangan berkilau halus'],
            'tanah-liat' => ['Tanah Liat', 'Lempung tanah liat alami pembakaran tradisional'],
            'manik-kaca' => ['Manik Kaca', 'Manik kaca warna-warni dirangkai manual per butir'],
        ];

        $products = [
            // [Bali]
            [
                'name' => 'Kain Endek Bali Motif Patra',
                'region_slug' => 'bali',
                'category_slug' => 'tenun-tekstil',
                'material_slug' => 'katun',
                'price' => 485000,
                'stock' => 12,
                'artisan_slug' => 'ni-luh-sari',
                'fair_trade_percent' => 90,
                'motif_note' => 'Motif flora patra ikat pakan ditenun rapat ATBM',
                'description' => 'Kain tenun ikat Endek khas Bali berbahan benang katun halus dengan motif flora patra tradisional. Ditenun menggunakan alat tenun bukan mesin untuk busana adat maupun kasual elegan.',
            ],
            [
                'name' => 'Tas Anyaman Ate Tenganan',
                'region_slug' => 'bali',
                'category_slug' => 'anyaman',
                'material_slug' => 'rumput-ate',
                'price' => 275000,
                'stock' => 15,
                'artisan_slug' => 'ni-luh-sari',
                'fair_trade_percent' => 90,
                'motif_note' => 'Anyaman spiral rapat khas Tenganan beraroma asap alami',
                'description' => 'Tas selempang anyaman tangan dari rumput ate asli Desa Tenganan, Karangasem. Dikeringkan dan diasapi alami dengan sabut kelapa sehingga kuat, harum khas, dan tahan lama.',
            ],
            [
                'name' => 'Topeng Barong Ukir Kayu Ubud',
                'region_slug' => 'bali',
                'category_slug' => 'ukiran-kayu',
                'material_slug' => 'kayu-jati',
                'price' => 650000,
                'stock' => 8,
                'artisan_slug' => 'i-wayan-darma',
                'fair_trade_percent' => 91,
                'motif_note' => 'Pahatan relief ekspresif & ukiran mahkota detail halus',
                'description' => 'Topeng Barong dekoratif hasil pahatan tangan dari kayu jati pilihan di Gianyar. Menampilkan detail ukiran halus simbol pelindung kebaikan dalam budaya Bali.',
            ],
            [
                'name' => 'Gelang Perak Celuk Jawan',
                'region_slug' => 'bali',
                'category_slug' => 'perhiasan-perak',
                'material_slug' => 'perak',
                'price' => 320000,
                'stock' => 20,
                'artisan_slug' => 'i-wayan-darma',
                'fair_trade_percent' => 90,
                'motif_note' => 'Ornamen butiran jawan & sulur bun khas Celuk',
                'description' => 'Gelang perak tempa khas Celuk dengan ornamen butiran jawan dan bun yang dirangkai manual. Ringan dipakai sehari-hari sekaligus bernilai seni tinggi.',
            ],

            // [NTT dan NTB]
            [
                'name' => 'Kain Tenun Ikat Sumba Timur',
                'region_slug' => 'ntt-dan-ntb',
                'category_slug' => 'tenun-tekstil',
                'material_slug' => 'katun',
                'price' => 1250000,
                'stock' => 6,
                'artisan_slug' => 'maria-rambu',
                'fair_trade_percent' => 92,
                'motif_note' => 'Motif kuda & flora Sumba dengan celupan akar mengkudu',
                'description' => 'Lembaran kain tenun ikat Sumba Timur berbahan katun pintal dengan pewarna alami akar mengkudu dan daun nila. Dihiasi motif kuda dan flora yang sarat filosofi leluhur.',
            ],
            [
                'name' => 'Dompet Anyaman Lontar Rote',
                'region_slug' => 'ntt-dan-ntb',
                'category_slug' => 'anyaman',
                'material_slug' => 'daun-lontar',
                'price' => 135000,
                'stock' => 25,
                'artisan_slug' => 'maria-rambu',
                'fair_trade_percent' => 89,
                'motif_note' => 'Pola anyam belah ketupat rapi bertekstur ringan',
                'description' => 'Dompet etnik ringkas hasil anyaman daun lontar kering khas Nusa Tenggara Timur. Bertekstur rapi, ringan, dan cocok sebagai aksesori ramah lingkungan.',
            ],
            [
                'name' => 'Selendang Songket Sasak Sukarara',
                'region_slug' => 'ntt-dan-ntb',
                'category_slug' => 'tenun-tekstil',
                'material_slug' => 'katun',
                'price' => 540000,
                'stock' => 10,
                'artisan_slug' => 'lalu-rahman',
                'fair_trade_percent' => 91,
                'motif_note' => 'Motif geometris Subahnale ditenun alat gedogan',
                'description' => 'Selendang tenun songket Sasak Sukarara berbahan katun lembut dengan motif subahnale geometris khas Lombok. Ditenun secara sabar memakai alat gedogan tradisional.',
            ],
            [
                'name' => 'Guci Gerabah Banyumulek Lombok',
                'region_slug' => 'ntt-dan-ntb',
                'category_slug' => 'gerabah-tembikar',
                'material_slug' => 'tanah-liat',
                'price' => 240000,
                'stock' => 14,
                'artisan_slug' => 'lalu-rahman',
                'fair_trade_percent' => 88,
                'motif_note' => 'Tekstur terakota hangat hasil pembakaran jerami',
                'description' => 'Guci dekoratif tanah liat khas sentra Banyumulek, Lombok Tengah, dibentuk manual dan dibakar tradisional dengan jerami untuk menghasilkan warna terakota hangat.',
            ],

            // [Kalimantan]
            [
                'name' => 'Tas Anjat Anyaman Rotan Dayak',
                'region_slug' => 'kalimantan',
                'category_slug' => 'anyaman',
                'material_slug' => 'rotan',
                'price' => 290000,
                'stock' => 18,
                'artisan_slug' => 'yohana-lawai',
                'fair_trade_percent' => 90,
                'motif_note' => 'Anyaman silinder motif pucuk rebung & pakis Dayak',
                'description' => 'Tas punggung silinder khas suku Dayak berbahan rotan hutan lestari yang dianyam rapat dengan motif alam Kalimantan. Lentur, kokoh, dan nyaman dibawa bepergian.',
            ],
            [
                'name' => 'Kalung Manik-Manik Dayak',
                'region_slug' => 'kalimantan',
                'category_slug' => 'perhiasan-perak',
                'material_slug' => 'manik-kaca',
                'price' => 185000,
                'stock' => 22,
                'artisan_slug' => 'yohana-lawai',
                'fair_trade_percent' => 90,
                'motif_note' => 'Susunan pola simetris warna primer khas Borneo',
                'description' => 'Kalung etnik berbahan manik kaca warna-warni khas Borneo dengan pola tradisional Dayak. Dirangkai manual per butir sehingga menghasilkan komposisi corak yang autentik.',
            ],
            [
                'name' => 'Kain Sasirangan Motif Gigi Haruan',
                'region_slug' => 'kalimantan',
                'category_slug' => 'tenun-tekstil',
                'material_slug' => 'katun',
                'price' => 380000,
                'stock' => 16,
                'artisan_slug' => 'hendra-saputra',
                'fair_trade_percent' => 90,
                'motif_note' => 'Corak zig-zag Gigi Haruan teknik jelujur & celup tangan',
                'description' => 'Kain Sasirangan khas Banjar berbahan katun sejuk yang dibuat lewat teknik jelujur dan celup tangan. Motif Gigi Haruan melambangkan ketajaman berpikir dan ketekunan.',
            ],
            [
                'name' => 'Kain Tenun Ulap Doyo Kutai',
                'region_slug' => 'kalimantan',
                'category_slug' => 'tenun-tekstil',
                'material_slug' => 'serat-doyo',
                'price' => 950000,
                'stock' => 7,
                'artisan_slug' => 'hendra-saputra',
                'fair_trade_percent' => 92,
                'motif_note' => 'Tekstur serat organik khas Dayak Benuaq motif flora hutan',
                'description' => 'Wastra langka Ulap Doyo berbahan serat daun doyo alami khas Kutai, Kalimantan. Memiliki tekstur serat organik yang kuat dengan motif flora dan fauna endemik.',
            ],

            // [Sumatera]
            [
                'name' => 'Kain Songket Palembang Motif Lepus',
                'region_slug' => 'sumatera',
                'category_slug' => 'tenun-tekstil',
                'material_slug' => 'sutra',
                'price' => 1450000,
                'stock' => 5,
                'artisan_slug' => 'siti-rahma',
                'fair_trade_percent' => 93,
                'motif_note' => 'Jalinan benang emas penuh motif Lepus klasik Palembang',
                'description' => 'Kain Songket Palembang mewah berbahan benang sutra halus dengan hiasan benang emas motif Lepus klasik. Ditenun penuh secara manual untuk busana upacara dan koleksi wastra.',
            ],
            [
                'name' => 'Pouch Anyaman Pandan Riau',
                'region_slug' => 'sumatera',
                'category_slug' => 'anyaman',
                'material_slug' => 'daun-pandan',
                'price' => 95000,
                'stock' => 30,
                'artisan_slug' => 'siti-rahma',
                'fair_trade_percent' => 89,
                'motif_note' => 'Anyaman silang rapat bertekstur halus & ringkas',
                'description' => 'Pouch serbaguna berbahan anyaman daun pandan olahan alami khas Sumatera. Praktis untuk menyimpan barang harian dengan sentuhan kriya tradisi yang rapi.',
            ],
            [
                'name' => 'Kain Ulos Mangiring Batak Toba',
                'region_slug' => 'sumatera',
                'category_slug' => 'tenun-tekstil',
                'material_slug' => 'katun',
                'price' => 680000,
                'stock' => 11,
                'artisan_slug' => 'hotman-siregar',
                'fair_trade_percent' => 92,
                'motif_note' => 'Garis sejajar marun-hitam simbol keselarasan keluarga',
                'description' => 'Kain tenun Ulos Mangiring khas Batak Toba berbahan katun pintal dengan corak merah marun dan hitam yang sakral, melambangkan doa keselarasan serta kebahagiaan keluarga.',
            ],
            [
                'name' => 'Bros Perak Koto Gadang',
                'region_slug' => 'sumatera',
                'category_slug' => 'perhiasan-perak',
                'material_slug' => 'perak',
                'price' => 410000,
                'stock' => 14,
                'artisan_slug' => 'hotman-siregar',
                'fair_trade_percent' => 91,
                'motif_note' => 'Pilinan kawat filigree halus bermotif kelopak bunga',
                'description' => 'Bros perak filigree kerajinan tangan bergaya Koto Gadang dengan pilinan kawat perak halus berbentuk flora Sumatera. Cocok disematkan pada kebaya maupun selendang wastra.',
            ],
        ];

        $dummyImageDir = storage_path('app/public/products/dummy');
        if (! is_dir($dummyImageDir)) {
            mkdir($dummyImageDir, 0775, true);
        }

        foreach ($products as $item) {
            $slug = Str::slug($item['name']);
            $artisan = $artisans[$item['artisan_slug']] ?? null;
            $categoryId = $categoryIds[$item['category_slug']] ?? null;
            $regionId = $regionIds[$item['region_slug']] ?? null;

            if (! $categoryId || ! $artisan) {
                continue;
            }

            $regionName = $regionNames[$item['region_slug']] ?? 'Nusantara';
            $categoryName = $categoryNames[$item['category_slug']] ?? 'Kriya Nusantara';
            [$materialName, $materialNote] = $materialMeta[$item['material_slug']] ?? ['Bahan Alami', 'Bahan alami pilihan dari daerah asal'];

            $slides = $this->generateProductSlideSvgs($dummyImageDir, [
                'slug' => $slug,
                'name' => $item['name'],
                'region_name' => $regionName,
                'category_name' => $categoryName,
                'material_name' => $materialName,
                'material_note' => $materialNote,
                'motif_note' => $item['motif_note'],
                'artisan_name' => $artisan['name'],
                'workshop_name' => $artisan['workshop_name'],
                'location' => $artisan['location'],
            ]);

            $attributes = [
                'category_id' => $categoryId,
                'region_id' => $regionId,
                'artisan_id' => $artisan['id'],
                'name' => $item['name'],
                'description' => $item['description'],
                'artisan_name' => $artisan['name'],
                'origin' => $artisan['location'],
                'price' => $item['price'],
                'fair_trade_percent' => $item['fair_trade_percent'],
                'stock' => $item['stock'],
                'image' => $slides[0]['path'],
                'status' => 'published',
            ];

            if ($hasMaterialIdCol) {
                $attributes['material_id'] = $materialIds[$item['material_slug']] ?? null;
            }

            if ($hasIsActiveCol) {
                $attributes['is_active'] = true;
            }

            $product = Product::updateOrCreate(
                ['slug' => $slug],
                $attributes
            );

            if ($hasProductImagesTable) {
                foreach ($slides as $slide) {
                    ProductImage::updateOrCreate(
                        [
                            'product_id' => $product->id,
                            'sort_order' => $slide['sort_order'],
                        ],
                        [
                            'path' => $slide['path'],
                            'label' => $slide['label'],
                            'alt' => $slide['alt'],
                            'is_primary' => $slide['is_primary'],
                        ]
                    );
                }
            }

            if ($hasFairPricesTable) {
                $minPrice = max(95000, (int) (round(($item['price'] * 0.85) / 5000) * 5000));
                $maxPrice = min(1450000, max($item['price'], (int) (round(($item['price'] * 1.15) / 5000) * 5000)));
                $minPrice = min($minPrice, $item['price']);
                $recommendedPrice = (int) (round((($minPrice + $maxPrice) / 2) / 5000) * 5000);
                $sharePercent = $item['fair_trade_percent'];
                $materialCost = (int) round($item['price'] * 0.25);
                $laborCost = (int) round($item['price'] * (($sharePercent - 25) / 100));

                FairPrice::updateOrCreate(
                    ['product_id' => $product->id],
                    [
                        'category_id' => $categoryId,
                        'region_id' => $regionId,
                        'min_price' => $minPrice,
                        'max_price' => $maxPrice,
                        'recommended_price' => $recommendedPrice,
                        'material_cost' => $materialCost,
                        'labor_cost' => $laborCost,
                        'artisan_share_percent' => $sharePercent,
                        'notes' => "Harga terverifikasi dalam rentang adil untuk karya {$item['name']} oleh {$artisan['name']} ({$artisan['location']}).",
                        'is_verified' => true,
                    ]
                );
            }
        }
    }

    /**
     * Menghasilkan 4 file SVG lokal berbeda (800x600) per produk di `storage/app/public/products/dummy/`.
     *
     * @param  array<string, string>  $meta
     * @return list<array{sort_order: int, path: string, label: string, alt: string, is_primary: bool}>
     */
    private function generateProductSlideSvgs(string $dir, array $meta): array
    {
        $slug = $meta['slug'];
        $slidesSpec = [
            [
                'sort_order' => 1,
                'filename' => "{$slug}.svg",
                'label' => 'Tampilan Utama',
                'alt' => "{$meta['name']} - Tampilan Utama ({$meta['region_name']})",
                'is_primary' => true,
                'badge' => $meta['region_name'],
                'headline' => $meta['name'],
                'subtitle' => "{$meta['category_name']} • {$meta['material_name']}",
                'footer' => 'UEMKAEM • TAMPILAN UTAMA KRIYA',
                'bg1' => '#F4EFE6',
                'bg2' => '#E5DBC9',
                'accent' => '#134E48',
                'accent2' => '#A53C19',
                'text' => '#1C1C18',
                'muted' => '#485552',
                'pattern' => 'diamond',
            ],
            [
                'sort_order' => 2,
                'filename' => "{$slug}-detail.svg",
                'label' => 'Detail Motif',
                'alt' => "{$meta['name']} - Detail Motif & Tekstur",
                'is_primary' => false,
                'badge' => 'DETAIL MOTIF & TEKSTUR',
                'headline' => $meta['name'],
                'subtitle' => $meta['motif_note'],
                'footer' => "CIRI KHAS KARYA • {$meta['region_name']}",
                'bg1' => '#F7EAE2',
                'bg2' => '#E7CFC0',
                'accent' => '#9E3A1A',
                'accent2' => '#134E48',
                'text' => '#261712',
                'muted' => '#664336',
                'pattern' => 'wave',
            ],
            [
                'sort_order' => 3,
                'filename' => "{$slug}-material.svg",
                'label' => 'Material',
                'alt' => "{$meta['name']} - Material {$meta['material_name']}",
                'is_primary' => false,
                'badge' => 'MATERIAL & BAHAN ALAMI',
                'headline' => "Bahan: {$meta['material_name']}",
                'subtitle' => "{$meta['name']} — {$meta['material_note']}",
                'footer' => '100% BAHAN LOKAL LESTARI',
                'bg1' => '#EAF2E8',
                'bg2' => '#D2E2CE',
                'accent' => '#1B5434',
                'accent2' => '#9A5B25',
                'text' => '#15241B',
                'muted' => '#3E5B49',
                'pattern' => 'botanical',
            ],
            [
                'sort_order' => 4,
                'filename' => "{$slug}-artisan.svg",
                'label' => 'Pengrajin',
                'alt' => "{$meta['name']} - Pengrajin {$meta['artisan_name']} ({$meta['location']})",
                'is_primary' => false,
                'badge' => 'INFO PENGRAJIN & ASAL',
                'headline' => $meta['artisan_name'],
                'subtitle' => "{$meta['workshop_name']} • {$meta['location']}",
                'footer' => "KARYA: {$meta['name']}",
                'bg1' => '#ECEFF4',
                'bg2' => '#D7DFEA',
                'accent' => '#203A52',
                'accent2' => '#A53C19',
                'text' => '#17202A',
                'muted' => '#445566',
                'pattern' => 'grid',
            ],
        ];

        $result = [];

        foreach ($slidesSpec as $spec) {
            $svg = $this->renderSlideSvg($spec);
            file_put_contents($dir . DIRECTORY_SEPARATOR . $spec['filename'], $svg);

            $result[] = [
                'sort_order' => $spec['sort_order'],
                'path' => '/storage/products/dummy/' . $spec['filename'],
                'label' => $spec['label'],
                'alt' => $spec['alt'],
                'is_primary' => $spec['is_primary'],
            ];
        }

        return $result;
    }

    /**
     * Merender markup SVG 800x600 bernuansa earthy dengan pola visual unik per jenis slide.
     *
     * @param  array<string, mixed>  $spec
     */
    private function renderSlideSvg(array $spec): string
    {
        $esc = static fn (string $v): string => htmlspecialchars($v, ENT_XML1, 'UTF-8');

        $badge = $esc($spec['badge']);
        $alt = $esc($spec['alt']);
        $footer = $esc(Str::upper($spec['footer']));

        $patternDef = match ($spec['pattern']) {
            'wave' => '<pattern id="pat" width="48" height="24" patternUnits="userSpaceOnUse">'
                . '<path d="M0 12 Q12 0 24 12 T48 12" fill="none" stroke="' . $spec['accent'] . '" stroke-opacity="0.11" stroke-width="1.6"/>'
                . '<circle cx="24" cy="12" r="2" fill="' . $spec['accent2'] . '" fill-opacity="0.12"/>'
                . '</pattern>',
            'botanical' => '<pattern id="pat" width="44" height="44" patternUnits="userSpaceOnUse">'
                . '<path d="M22 6 C30 14 30 30 22 38 C14 30 14 14 22 6 Z" fill="none" stroke="' . $spec['accent'] . '" stroke-opacity="0.10" stroke-width="1.4"/>'
                . '<line x1="22" y1="8" x2="22" y2="36" stroke="' . $spec['accent2'] . '" stroke-opacity="0.09" stroke-width="1"/>'
                . '</pattern>',
            'grid' => '<pattern id="pat" width="36" height="36" patternUnits="userSpaceOnUse">'
                . '<rect x="6" y="6" width="24" height="24" rx="4" fill="none" stroke="' . $spec['accent'] . '" stroke-opacity="0.09" stroke-width="1.2"/>'
                . '<circle cx="18" cy="18" r="2.2" fill="' . $spec['accent2'] . '" fill-opacity="0.11"/>'
                . '</pattern>',
            default => '<pattern id="pat" width="40" height="40" patternUnits="userSpaceOnUse">'
                . '<path d="M20 4 L36 20 L20 36 L4 20 Z" fill="none" stroke="' . $spec['accent'] . '" stroke-opacity="0.08" stroke-width="1.2"/>'
                . '<circle cx="20" cy="20" r="2.2" fill="' . $spec['accent2'] . '" fill-opacity="0.10"/>'
                . '</pattern>',
        };

        $emblem = match ($spec['pattern']) {
            'wave' => '<circle cx="0" cy="0" r="36" fill="' . $spec['accent'] . '" fill-opacity="0.12"/>'
                . '<circle cx="0" cy="0" r="20" fill="none" stroke="' . $spec['accent'] . '" stroke-width="2.4"/>'
                . '<circle cx="0" cy="0" r="9" fill="' . $spec['accent2'] . '" fill-opacity="0.85"/>',
            'botanical' => '<circle cx="0" cy="0" r="36" fill="' . $spec['accent'] . '" fill-opacity="0.12"/>'
                . '<path d="M0 -22 C14 -12 14 12 0 22 C-14 12 -14 -12 0 -22 Z" fill="' . $spec['accent'] . '" fill-opacity="0.82"/>'
                . '<line x1="0" y1="-16" x2="0" y2="16" stroke="#FFFFFF" stroke-width="2"/>',
            'grid' => '<circle cx="0" cy="0" r="36" fill="' . $spec['accent'] . '" fill-opacity="0.12"/>'
                . '<rect x="-16" y="-16" width="32" height="32" rx="8" fill="none" stroke="' . $spec['accent'] . '" stroke-width="2.5"/>'
                . '<circle cx="0" cy="0" r="7" fill="' . $spec['accent2'] . '" fill-opacity="0.88"/>',
            default => '<circle cx="0" cy="0" r="36" fill="' . $spec['accent'] . '" fill-opacity="0.10"/>'
                . '<path d="M0 -20 L20 0 L0 20 L-20 0 Z" fill="none" stroke="' . $spec['accent'] . '" stroke-width="2.5"/>'
                . '<path d="M0 -10 L10 0 L0 10 L-10 0 Z" fill="' . $spec['accent2'] . '" fill-opacity="0.85"/>',
        };

        $headlineLines = $this->wrapSvgText($spec['headline'], 24);
        $subtitleLines = $this->wrapSvgText($spec['subtitle'], 42);

        $startY = count($headlineLines) === 1 ? 305 : 284;
        $headlineSvg = '';
        foreach ($headlineLines as $i => $line) {
            $y = $startY + ($i * 46);
            $headlineSvg .= '  <text x="400" y="' . $y . '" text-anchor="middle" font-family="Segoe UI, Plus Jakarta Sans, Arial, sans-serif" font-size="34" font-weight="700" fill="' . $spec['text'] . '">' . $esc($line) . "</text>\n";
        }

        $subStartY = $startY + (count($headlineLines) * 46) + 12;
        $subtitleSvg = '';
        foreach ($subtitleLines as $i => $line) {
            $y = $subStartY + ($i * 26);
            $subtitleSvg .= '  <text x="400" y="' . $y . '" text-anchor="middle" font-family="Segoe UI, Plus Jakarta Sans, Arial, sans-serif" font-size="18" font-weight="500" fill="' . $spec['muted'] . '">' . $esc($line) . "</text>\n";
        }

        $badgeWidth = max(210, min(360, mb_strlen($spec['badge']) * 11 + 56));
        $badgeX = (int) round((800 - $badgeWidth) / 2);

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="800" height="600" viewBox="0 0 800 600" role="img" aria-label="{$alt}">
  <defs>
    <linearGradient id="bg" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="{$spec['bg1']}"/>
      <stop offset="100%" stop-color="{$spec['bg2']}"/>
    </linearGradient>
    {$patternDef}
  </defs>
  <rect width="800" height="600" fill="url(#bg)"/>
  <rect width="800" height="600" fill="url(#pat)"/>
  <rect x="34" y="34" width="732" height="532" rx="22" fill="none" stroke="{$spec['accent']}" stroke-opacity="0.20" stroke-width="2"/>
  <rect x="46" y="46" width="708" height="508" rx="16" fill="none" stroke="{$spec['accent2']}" stroke-opacity="0.16" stroke-width="1" stroke-dasharray="6 6"/>
  <g transform="translate(400, 146)">
    {$emblem}
  </g>
  <rect x="{$badgeX}" y="200" width="{$badgeWidth}" height="34" rx="17" fill="{$spec['accent']}"/>
  <text x="400" y="222" text-anchor="middle" font-family="Segoe UI, Plus Jakarta Sans, Arial, sans-serif" font-size="13" font-weight="700" letter-spacing="1.3" fill="#FFFFFF">{$badge}</text>
{$headlineSvg}{$subtitleSvg}  <line x1="300" y1="490" x2="500" y2="490" stroke="{$spec['accent2']}" stroke-opacity="0.38" stroke-width="1.5"/>
  <text x="400" y="518" text-anchor="middle" font-family="Segoe UI, Plus Jakarta Sans, Arial, sans-serif" font-size="12" font-weight="700" letter-spacing="2.2" fill="{$spec['accent']}">{$footer}</text>
</svg>
SVG;
    }

    /**
     * Memecah teks panjang menjadi beberapa baris agar tidak meluap pada SVG.
     *
     * @return list<string>
     */
    private function wrapSvgText(string $text, int $maxChars): array
    {
        $words = preg_split('/\s+/', trim($text)) ?: [];
        $lines = [''];

        foreach ($words as $word) {
            $last = count($lines) - 1;
            $candidate = $lines[$last] === '' ? $word : $lines[$last] . ' ' . $word;
            if (mb_strlen($candidate) <= $maxChars || $lines[$last] === '') {
                $lines[$last] = $candidate;
            } else {
                $lines[] = $word;
            }
        }

        return $lines;
    }
}
