<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\Attachment;
use App\Models\Category;
use App\Models\Location;
use App\Models\Organization;
use App\Models\User;
use App\Support\Tenancy\OrganizationContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Katalog produk demo lengkap dengan foto dan deskripsi yang sesuai.
 *
 * Sepuluh aset dibuat di organisasi `kantor-pusat` dengan kode PRD-0001 s.d.
 * PRD-0010. Foto disimpan di database/seeders/products dan disalin ke disk
 * lokal (storage/app/private/attachments/{organization_id}/seed-products).
 *
 * Idempoten: kode aset dan path foto dipakai sebagai kunci. Jalankan:
 * php artisan db:seed --class=DemoProductSeeder
 */
class DemoProductSeeder extends Seeder
{
    private const ORGANIZATION_SLUG = 'kantor-pusat';

    /**
     * @var array<int, array{
     *     code: string,
     *     name: string,
     *     category: string,
     *     location: string,
     *     condition: string,
     *     lifecycle: string,
     *     serial_number: string,
     *     purchase_date: string,
     *     purchase_price: int,
     *     warranty_until: string|null,
     *     description: string,
     *     notes: string,
     *     photo: string
     * }>
     */
    private const PRODUCTS = [
        [
            'code' => 'PRD-0001',
            'name' => 'Laptop ASUS ProArt StudioBook 14',
            'category' => 'Elektronik',
            'location' => 'Gudang Utama',
            'condition' => Asset::CONDITION_EXCELLENT,
            'lifecycle' => Asset::LIFECYCLE_ACTIVE,
            'serial_number' => 'PRA-14-2025-001',
            'purchase_date' => '2025-02-14',
            'purchase_price' => 21_500_000,
            'warranty_until' => '2028-02-14',
            'description' => 'Laptop 14 inci untuk produksi konten dengan layar OLED 2.8K, prosesor AMD Ryzen 9, RAM 32 GB, dan SSD 1 TB. Dilengkapi port HDMI, USB-C, dan pembaca kartu SD. Cocok untuk editing foto/video, desain grafis, dan rendering ringan.',
            'notes' => 'Termasuk charger 120 W dan tas sleeve. Lisensi Adobe tidak termasuk.',
            'photo' => 'laptop-asus-proart-14.jpg',
        ],
        [
            'code' => 'PRD-0002',
            'name' => 'Kamera Sony Alpha A6400',
            'category' => 'Kamera & Multimedia',
            'location' => 'Studio',
            'condition' => Asset::CONDITION_EXCELLENT,
            'lifecycle' => Asset::LIFECYCLE_ACTIVE,
            'serial_number' => 'SNY-A6400-2024-014',
            'purchase_date' => '2024-05-18',
            'purchase_price' => 14_500_000,
            'warranty_until' => '2027-05-18',
            'description' => 'Kamera mirrorless APS-C 24,2 MP dengan autofokus real-time eye tracking, perekaman video 4K, dan layar flip. Termasuk lensa kit 16-50mm, dua baterai, dan charger. Cocok untuk dokumentasi acara, wawancara, dan konten media sosial.',
            'notes' => 'Simpan di dry box setelah dipakai. Kartu memori tidak termasuk.',
            'photo' => 'camera-sony-a6400.jpg',
        ],
        [
            'code' => 'PRD-0003',
            'name' => 'Proyektor Epson EB-X06',
            'category' => 'Kamera & Multimedia',
            'location' => 'Ruang Multimedia',
            'condition' => Asset::CONDITION_GOOD,
            'lifecycle' => Asset::LIFECYCLE_ACTIVE,
            'serial_number' => 'EPS-EBX06-2024-007',
            'purchase_date' => '2024-03-20',
            'purchase_price' => 6_100_000,
            'warranty_until' => '2027-03-20',
            'description' => 'Proyektor LCD XGA 3.600 lumen dengan koneksi HDMI dan VGA, cocok untuk presentasi ruang rapat dan kelas. Mendukung koreksi trapezoidal serta speaker internal.',
            'notes' => 'Termasuk remote, kabel HDMI 3 m, dan tas jinjing.',
            'photo' => 'projector-epson-eb-x06.jpg',
        ],
        [
            'code' => 'PRD-0004',
            'name' => 'Mikrofon Rode Wireless GO II',
            'category' => 'Kamera & Multimedia',
            'location' => 'Studio',
            'condition' => Asset::CONDITION_GOOD,
            'lifecycle' => Asset::LIFECYCLE_ACTIVE,
            'serial_number' => 'RDE-WGO2-2025-021',
            'purchase_date' => '2025-01-15',
            'purchase_price' => 4_600_000,
            'warranty_until' => '2027-01-15',
            'description' => 'Sistem mikrofon nirkabel dual-channel dengan dua transmitter dan satu receiver, rekaman internal hingga 24 jam, serta jangkauan hingga 200 m. Cocok untuk wawancara, vlog, dan produksi video lapangan.',
            'notes' => 'Termasuk kabel USB-C, kabel TRS, dan windshield. Periksa baterai sebelum dipinjam.',
            'photo' => 'microphone-rode-wireless-go-ii.jpg',
        ],
        [
            'code' => 'PRD-0005',
            'name' => 'Tripod Manfrotto Compact Action',
            'category' => 'Kamera & Multimedia',
            'location' => 'Studio',
            'condition' => Asset::CONDITION_GOOD,
            'lifecycle' => Asset::LIFECYCLE_ACTIVE,
            'serial_number' => 'MFT-CA-2025-009',
            'purchase_date' => '2025-01-20',
            'purchase_price' => 1_750_000,
            'warranty_until' => '2027-01-20',
            'description' => 'Tripod aluminium ringan dengan head ball dan quick-release plate, tinggi maksimal 165 cm, serta mendukung kamera hingga 5 kg. Cocok untuk foto dan video di lokasi.',
            'notes' => 'Termasuk tas tripod. Pastikan tuas quick-release terkunci sebelum dipakai.',
            'photo' => 'tripod-manfrotto-compact-action.jpg',
        ],
        [
            'code' => 'PRD-0006',
            'name' => 'Printer Epson EcoTank L3210',
            'category' => 'Elektronik',
            'location' => 'Ruang Rapat Utama',
            'condition' => Asset::CONDITION_GOOD,
            'lifecycle' => Asset::LIFECYCLE_ACTIVE,
            'serial_number' => 'EPS-L3210-2025-003',
            'purchase_date' => '2025-03-10',
            'purchase_price' => 2_450_000,
            'warranty_until' => '2027-03-10',
            'description' => 'Printer all-in-one (cetak, scan, copy) dengan tangki tinta refillable, koneksi USB, dan kecepatan cetak hingga 10 ppm. Cocok untuk kebutuhan dokumen kantor harian.',
            'notes' => 'Tinta refill tersedia di gudang. Gunakan kertas sesuai jenis cetakan.',
            'photo' => 'printer-epson-ecotank-l3210.jpg',
        ],
        [
            'code' => 'PRD-0007',
            'name' => 'Monitor Dell UltraSharp 27"',
            'category' => 'Elektronik',
            'location' => 'Ruang Rapat Utama',
            'condition' => Asset::CONDITION_EXCELLENT,
            'lifecycle' => Asset::LIFECYCLE_ACTIVE,
            'serial_number' => 'DLL-U2723-2024-005',
            'purchase_date' => '2024-01-22',
            'purchase_price' => 4_800_000,
            'warranty_until' => '2027-01-22',
            'description' => 'Monitor IPS 27 inci QHD 2560x1440 dengan cakupan warna sRGB 99%, port HDMI/DisplayPort, dan stand ergonomis (tinggi, pivot, tilt). Cocok untuk desain dan kerja multitasking.',
            'notes' => 'Termasuk kabel HDMI dan DisplayPort. Hindari cairan pembersih berbasis alkohol.',
            'photo' => 'monitor-dell-ultrasharp-27.jpg',
        ],
        [
            'code' => 'PRD-0008',
            'name' => 'Bor Bosch GSB 16 RE',
            'category' => 'Perkakas',
            'location' => 'Gudang Utama',
            'condition' => Asset::CONDITION_GOOD,
            'lifecycle' => Asset::LIFECYCLE_ACTIVE,
            'serial_number' => 'BSH-GSB16-2025-012',
            'purchase_date' => '2025-02-28',
            'purchase_price' => 1_450_000,
            'warranty_until' => '2027-02-28',
            'description' => 'Bor listrik impact 750 W dengan chuck 16 mm, kecepatan variabel, dan fungsi reverse. Cocok untuk pengeboran kayu, logam, dan beton ringan.',
            'notes' => 'Termasuk handle samping dan set mata bor. Wajib memakai kacamata pelindung saat digunakan.',
            'photo' => 'drill-bosch-gsb-16-re.jpg',
        ],
        [
            'code' => 'PRD-0009',
            'name' => 'Sepeda Gunung Polygon Monza 7',
            'category' => 'Olahraga',
            'location' => 'Gudang Utama',
            'condition' => Asset::CONDITION_GOOD,
            'lifecycle' => Asset::LIFECYCLE_ACTIVE,
            'serial_number' => 'PLG-MONZA7-2024-018',
            'purchase_date' => '2024-08-09',
            'purchase_price' => 3_200_000,
            'warranty_until' => '2027-08-09',
            'description' => 'Sepeda gunung hardtail 27,5 inci dengan frame aluminium, 21 kecepatan, rem cakram mekanik, dan suspensi depan. Cocok untuk jalur ringan hingga menengah.',
            'notes' => 'Termasuk pompa mini dan kunci. Helm tidak termasuk.',
            'photo' => 'bicycle-polygon-monza-7.jpg',
        ],
        [
            'code' => 'PRD-0010',
            'name' => 'Bola Basket Molten GG7X',
            'category' => 'Olahraga',
            'location' => 'Aula',
            'condition' => Asset::CONDITION_GOOD,
            'lifecycle' => Asset::LIFECYCLE_ACTIVE,
            'serial_number' => 'MLT-GG7X-2024-002',
            'purchase_date' => '2024-02-01',
            'purchase_price' => 650_000,
            'warranty_until' => null,
            'description' => 'Bola basket indoor ukuran 7 dengan bahan composite leather dan konstruksi 12 panel, memberikan cengkeraman dan pantulan yang konsisten untuk latihan maupun pertandingan.',
            'notes' => 'Simpan di rak bola dan hindari permukaan basah. Pompa tersedia di gudang.',
            'photo' => 'basketball-molten-gg7x.jpg',
        ],
    ];

    public function run(): void
    {
        $organization = Organization::query()
            ->where('slug', self::ORGANIZATION_SLUG)
            ->first();

        if ($organization === null) {
            $this->call(FoundationSeeder::class);
            $organization = Organization::query()
                ->where('slug', self::ORGANIZATION_SLUG)
                ->firstOrFail();
        }

        $context = app(OrganizationContext::class);
        $context->set($organization);

        try {
            $adminId = User::query()
                ->where('email', 'admin@lendora.test')
                ->value('id');

            $categories = $this->categories($organization);
            $locations = $this->locations($organization);

            foreach (self::PRODUCTS as $product) {
                $asset = Asset::query()->updateOrCreate(
                    ['code' => $product['code']],
                    [
                        'organization_id' => $organization->getKey(),
                        'name' => $product['name'],
                        'description' => $product['description'],
                        'category_id' => $categories[$product['category']]->getKey(),
                        'location_id' => $locations[$product['location']]->getKey(),
                        'condition' => $product['condition'],
                        'lifecycle_status' => $product['lifecycle'],
                        'serial_number' => $product['serial_number'],
                        'purchase_date' => $product['purchase_date'],
                        'purchase_price' => $product['purchase_price'],
                        'warranty_until' => $product['warranty_until'],
                        'notes' => $product['notes'],
                    ],
                );

                $this->attachPhoto($asset, $product['photo'], $adminId);
            }

            $this->command?->info(sprintf(
                'Katalog produk demo siap: %d produk berfoto di %s.',
                count(self::PRODUCTS),
                self::ORGANIZATION_SLUG,
            ));
        } finally {
            $context->clear();
        }
    }

    /**
     * @return array<string, Category>
     */
    private function categories(Organization $organization): array
    {
        $result = [];

        foreach ([
            'Elektronik' => 'Perangkat listrik bergerak dan tetap.',
            'Kamera & Multimedia' => 'Peralatan presentasi dan produksi visual.',
            'Perkakas' => 'Peralatan kerja dan pemeliharaan.',
            'Olahraga' => 'Peralatan kegiatan olahraga.',
        ] as $name => $description) {
            $result[$name] = Category::query()->firstOrCreate(
                [
                    'organization_id' => $organization->getKey(),
                    'name' => $name,
                ],
                ['description' => $description],
            );
        }

        return $result;
    }

    /**
     * @return array<string, Location>
     */
    private function locations(Organization $organization): array
    {
        $result = [];

        foreach (['Gudang Utama', 'Studio', 'Ruang Multimedia', 'Ruang Rapat Utama', 'Aula'] as $name) {
            $result[$name] = Location::query()->firstOrCreate(
                [
                    'organization_id' => $organization->getKey(),
                    'name' => $name,
                    'parent_id' => null,
                ],
                ['level' => 1],
            );
        }

        return $result;
    }

    private function attachPhoto(Asset $asset, string $filename, ?int $uploadedBy): void
    {
        $source = database_path('seeders/products/'.$filename);

        if (! is_file($source)) {
            $this->command?->warn("Foto produk tidak ditemukan: {$source}");

            return;
        }

        $disk = Storage::disk();
        $path = sprintf(
            'attachments/%d/seed-products/%s-%s',
            $asset->organization_id,
            $asset->code,
            $filename,
        );

        $disk->put($path, file_get_contents($source));

        Attachment::query()->updateOrCreate(
            [
                'attachable_type' => $asset->getMorphClass(),
                'attachable_id' => $asset->getKey(),
                'path' => $path,
            ],
            [
                'organization_id' => $asset->organization_id,
                'type' => Attachment::TYPE_PHOTO,
                'mime_type' => 'image/jpeg',
                'size' => $disk->size($path),
                'uploaded_by' => $uploadedBy,
            ],
        );
    }
}
