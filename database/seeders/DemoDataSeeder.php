<?php

namespace Database\Seeders;

use App\Actions\CloneQuotationAction;
use App\Actions\CreateQuotationRevisionAction;
use App\Actions\TransitionQuotationStatusAction;
use App\Enums\QuotationStatus;
use App\Models\CompanyProfile;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\User;
use App\Services\DocumentNumberGenerator;
use App\Services\QuotationCalculatorService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DemoDataSeeder extends Seeder
{
    private const DEMO_PASSWORD = 'password';

    private const LOGO_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAPAAAABQCAIAAACoK28rAAAACXBIWXMAAA7EAAAOxAGVKw4bAAABv0lEQVR4nO3dS27iQBRA0aSVeVhYs6VIYUvZWJbQg5YQKhvHfKTgyzkjICrzBjemigmv738/X6Diz28PAPckaFIETYqgSRE0KYImRdCkCJoUQZMiaFIETYqgSRE0KYImRdCkCJoUQZMiaFIETYqgSRE0KYImRdCkCJoUQZMiaFIETYqgSRE0KYImRdCkCJoUQZMiaFLefnuAC3x/fRwf7/aH0xePT4dXTpcMC9e8y+x7zf51eYxzw3N3mwl6yPT762OoZ1rwbGTDwnNOQxyWLCyfHePH4bmjbWw5hjTPRTN7Bz212x8uLencnX5h1IWar7ggF9lG0D8acnnyMZ7ZZrYcV9jtD9P75e2p2Q0/snLQL5Pg7rJ/FfEj21jQ03Pe0YN09iBjPK2N7aGdqFi2jaBnv+td843y7ekvfCasNPwT3n5BFmxmyzGc8P4/Xc7ilkPhwsnvigtOh18zA1d49eP1lGxjywErCZoUQZMiaFIETYqgSRE0KYImRdCkCJoUQZMiaFIETYqgSRE0KYImRdCkCJoUQZMiaFIETYqgSRE0KYImRdCkCJoUQZMiaFIETYqgSRE0KYImRdCkCJqUf5guqEI7J/MoAAAAAElFTkSuQmCC';

    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);

        $profile = $this->seedCompanyProfile();
        $users = $this->seedUsers();
        $customers = $this->seedCustomers($users);
        $products = $this->seedProducts();

        $this->seedQuotations($profile, $users, $customers, $products);
    }

    private function seedCompanyProfile(): CompanyProfile
    {
        Storage::disk('public')->put('logos/demo-logo.png', base64_decode(self::LOGO_BASE64));

        $profile = CompanyProfile::query()->updateOrCreate(
            ['id' => 1],
            [
                'name' => 'PT Demo Nusantara',
                'code' => 'DEMO',
                'npwp' => '01.234.567.8-901.000',
                'address' => 'Jl. Merdeka No. 88, RT 01/RW 02, Jakarta Selatan 12190',
                'phone' => '+62 21 5550 1234',
                'email' => 'penawaran@demo-nusantara.test',
                'logo_path' => 'logos/demo-logo.png',
                'bank_account_info' => "Bank Mandiri\nNo. Rekening 123-00-0987654-321\nA/N PT Demo Nusantara",
                'default_terms' => "Harga berlaku 30 hari sejak tanggal penawaran.\nPembayaran 50% DP sebelum pengerjaan, 50% pelunasan.\nHarga belum termasuk biaya pengiriman ke luar Jabodetabek.",
                'default_tax_rate' => 11.00,
            ],
        );

        return $profile;
    }

    /**
     * @return array{
     *     sales_executive: User,
     *     sales_manager: User,
     *     sales_admin: User,
     *     director: User,
     *     finance: User,
     *     inactive_sales: User
     * }
     */
    private function seedUsers(): array
    {
        $accounts = [
            'sales_executive' => ['Rina Pratama', 'sales.executive@example.test', 'sales_executive', true],
            'sales_manager' => ['Budi Santoso', 'sales.manager@example.test', 'sales_manager', true],
            'sales_admin' => ['Dewi Lestari', 'sales.admin@example.test', 'sales_admin', true],
            'director' => ['Hendra Wijaya', 'director@example.test', 'director', true],
            'finance' => ['Siti Nurhaliza', 'finance@example.test', 'finance', true],
            'inactive_sales' => ['Andi Nonaktif', 'inactive.sales@example.test', 'sales_executive', false],
        ];

        $users = [];

        foreach ($accounts as $key => [$name, $email, $role, $isActive]) {
            $user = User::query()->updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => Hash::make(self::DEMO_PASSWORD),
                    'is_active' => $isActive,
                ],
            );

            $user->forceFill(['email_verified_at' => now()])->save();
            $user->syncRoles([$role]);

            $users[$key] = $user;
        }

        /** @var array{sales_executive: User, sales_manager: User, sales_admin: User, director: User, finance: User, inactive_sales: User} $users */
        return $users;
    }

    /**
     * @param  array<string, User>  $users
     * @return array{maju: Customer, sumber: Customer, karya: Customer, global: Customer, deleted: Customer}
     */
    private function seedCustomers(array $users): array
    {
        $customers = [
            'maju' => Customer::query()->updateOrCreate(
                ['company_name' => 'PT Maju Bersama'],
                [
                    'sales_owner_id' => $users['sales_executive']->id,
                    'pic_name' => 'Arif Permana',
                    'pic_title' => 'Procurement Manager',
                    'email' => 'arif@maju-bersama.test',
                    'phone' => '+62 811 1000 1001',
                    'npwp' => '02.111.222.3-401.000',
                    'billing_address' => 'Jl. Sudirman Kav. 10, Jakarta Pusat 10220',
                    'default_payment_terms' => 'Net 30',
                ],
            ),
            'sumber' => Customer::query()->updateOrCreate(
                ['company_name' => 'CV Sumber Rejeki'],
                [
                    'sales_owner_id' => $users['sales_executive']->id,
                    'pic_name' => 'Linda Kusuma',
                    'pic_title' => 'Direktur',
                    'email' => 'linda@sumber-rejeki.test',
                    'phone' => '+62 812 2000 2002',
                    'npwp' => '03.222.333.4-402.000',
                    'billing_address' => 'Jl. Asia Afrika No. 25, Bandung 40112',
                    'default_payment_terms' => 'DP 50%',
                ],
            ),
            'karya' => Customer::query()->updateOrCreate(
                ['company_name' => 'PT Karya Teknologi'],
                [
                    'sales_owner_id' => $users['sales_manager']->id,
                    'pic_name' => 'Rudi Hartono',
                    'pic_title' => 'CTO',
                    'email' => 'rudi@karya-teknologi.test',
                    'phone' => '+62 813 3000 3003',
                    'npwp' => '04.333.444.5-403.000',
                    'billing_address' => 'Jl. Gatot Subroto No. 45, Surabaya 60264',
                    'default_payment_terms' => 'Net 14',
                ],
            ),
            'global' => Customer::query()->updateOrCreate(
                ['company_name' => 'PT Global Mandiri'],
                [
                    'sales_owner_id' => $users['sales_executive']->id,
                    'pic_name' => 'Maya Sari',
                    'pic_title' => 'Finance Manager',
                    'email' => 'maya@global-mandiri.test',
                    'phone' => '+62 814 4000 4004',
                    'npwp' => '05.444.555.6-404.000',
                    'billing_address' => 'Jl. Pemuda No. 7, Semarang 50132',
                    'default_payment_terms' => 'Net 30',
                ],
            ),
        ];

        $deleted = Customer::withTrashed()->updateOrCreate(
            ['company_name' => 'PT Sudah Dihapus'],
            [
                'sales_owner_id' => $users['sales_manager']->id,
                'pic_name' => 'Kontak Lama',
                'pic_title' => 'PIC',
                'email' => 'lama@example.test',
                'phone' => '+62 815 5000 5005',
                'npwp' => null,
                'billing_address' => 'Alamat lama',
                'default_payment_terms' => 'Net 30',
            ],
        );
        $deleted->delete();

        $customers['deleted'] = $deleted;

        /** @var array{maju: Customer, sumber: Customer, karya: Customer, global: Customer, deleted: Customer} $customers */
        return $customers;
    }

    /**
     * @return array<string, Product>
     */
    private function seedProducts(): array
    {
        $definitions = [
            'erp' => ['SRV-001', 'Implementasi ERP', 'Jasa implementasi modul ERP dan migrasi data awal.', 'service', 'paket', '25000000', '18000000', true, true],
            'konsultasi' => ['SRV-002', 'Konsultasi Bisnis', 'Konsultasi proses bisnis dan penyusunan SOP.', 'service', 'mandays', '1500000', '900000', true, true],
            'training' => ['SRV-003', 'Training Pengguna', 'Pelatihan pengguna sistem dan dokumentasi.', 'service', 'paket', '750000', '400000', true, true],
            'instalasi' => ['SRV-004', 'Jasa Pengiriman & Instalasi', 'Pengiriman perangkat dan instalasi on-site.', 'service', 'paket', '500000', '250000', false, true],
            'server' => ['HW-001', 'Server Aplikasi', 'Server aplikasi rak-mount dengan garansi satu tahun.', 'goods', 'unit', '18000000', '13000000', true, true],
            'lisensi' => ['HW-002', 'Lisensi Tahunan', 'Lisensi tahunan per pengguna.', 'goods', 'unit', '2500000', '1400000', true, true],
            'lama' => ['SRV-OLD', 'Paket Lama (Nonaktif)', 'Produk lama yang sudah tidak aktif.', 'service', 'paket', '9000000', '6000000', true, false],
        ];

        $products = [];

        foreach ($definitions as $key => [$sku, $name, $description, $type, $unit, $basePrice, $costPrice, $isTaxable, $isActive]) {
            $products[$key] = Product::query()->updateOrCreate(
                ['sku' => $sku],
                [
                    'name' => $name,
                    'description' => $description,
                    'type' => $type,
                    'unit' => $unit,
                    'base_price' => $basePrice,
                    'cost_price' => $costPrice,
                    'is_taxable' => $isTaxable,
                    'is_active' => $isActive,
                ],
            );
        }

        return $products;
    }

    /**
     * @param  array<string, User>  $users
     * @param  array<string, Customer>  $customers
     * @param  array<string, Product>  $products
     */
    private function seedQuotations(
        CompanyProfile $profile,
        array $users,
        array $customers,
        array $products,
    ): void {
        $sales = $users['sales_executive'];
        $admin = $users['sales_admin'];
        $manager = $users['sales_manager'];

        $alreadySeeded = Quotation::query()
            ->whereIn('created_by', [$sales->id, $admin->id])
            ->exists();

        if ($alreadySeeded) {
            return;
        }

        $numbers = app(DocumentNumberGenerator::class);
        $transitions = app(TransitionQuotationStatusAction::class);
        $revisions = app(CreateQuotationRevisionAction::class);
        $clones = app(CloneQuotationAction::class);

        $today = now('Asia/Jakarta')->toDateString();
        $validUntil = now('Asia/Jakarta')->addDays(30)->toDateString();
        $pastDate = now('Asia/Jakarta')->subDays(10)->toDateString();
        $yesterday = now('Asia/Jakarta')->subDay()->toDateString();
        $taxRate = (string) $profile->default_tax_rate;

        DB::transaction(function () use (
            $sales,
            $admin,
            $manager,
            $customers,
            $products,
            $numbers,
            $transitions,
            $revisions,
            $clones,
            $today,
            $validUntil,
            $pastDate,
            $yesterday,
            $taxRate,
        ) {
            // 1. Draft
            $this->createDraft(
                $sales,
                $customers['maju'],
                [
                    $this->productLine($products['erp'], '1'),
                    $this->productLine($products['konsultasi'], '10'),
                ],
                $today,
                $validUntil,
                'percentage',
                '10',
                'Net 30',
                'Termin pembayaran sesuai kesepakatan.',
                $taxRate,
                $numbers,
            );

            // 2. Submitted (created by Sales Admin)
            $submitted = $this->createDraft(
                $admin,
                $customers['maju'],
                [
                    $this->productLine($products['training'], '5'),
                    $this->productLine($products['server'], '2'),
                ],
                $today,
                $validUntil,
                'fixed',
                '1000000',
                'Net 30',
                null,
                $taxRate,
                $numbers,
            );
            $transitions->execute($submitted, QuotationStatus::Submitted, $admin, null, [], '127.0.0.1');

            // 3. Approved (latest, exportable)
            $approved = $this->createDraft(
                $sales,
                $customers['sumber'],
                [
                    $this->productLine($products['erp'], '1'),
                    $this->productLine($products['instalasi'], '2'),
                    $this->adHocLine('Migrasi Data Historis', 'Migrasi 5 tahun data transaksi.', 'paket', '2', '3250000', 'percentage', '5', true),
                ],
                $today,
                $validUntil,
                'percentage',
                '5',
                'DP 50%',
                null,
                $taxRate,
                $numbers,
            );
            $transitions->execute($approved, QuotationStatus::Submitted, $sales, null, [], '127.0.0.1');
            $transitions->execute($approved, QuotationStatus::Approved, $manager, null, [], '127.0.0.1');

            // 4. Rejected
            $rejected = $this->createDraft(
                $sales,
                $customers['global'],
                [
                    $this->productLine($products['server'], '4'),
                    $this->productLine($products['lisensi'], '20'),
                ],
                $today,
                $validUntil,
                'fixed',
                '0',
                'Net 30',
                null,
                $taxRate,
                $numbers,
            );
            $transitions->execute($rejected, QuotationStatus::Submitted, $sales, null, [], '127.0.0.1');
            $transitions->execute($rejected, QuotationStatus::Rejected, $manager, 'Harga melebihi anggaran klien.', [], '127.0.0.1');

            // 5. Sent (exportable)
            $sent = $this->createDraft(
                $sales,
                $customers['global'],
                [
                    $this->productLine($products['konsultasi'], '15'),
                    $this->productLine($products['training'], '3'),
                ],
                $today,
                $validUntil,
                'percentage',
                '5',
                'Net 14',
                null,
                $taxRate,
                $numbers,
            );
            $transitions->execute($sent, QuotationStatus::Submitted, $sales, null, [], '127.0.0.1');
            $transitions->execute($sent, QuotationStatus::Approved, $manager, null, [], '127.0.0.1');
            $transitions->execute($sent, QuotationStatus::Sent, $sales, null, [], '127.0.0.1');

            // 6. Accepted
            $accepted = $this->createDraft(
                $sales,
                $customers['maju'],
                [
                    $this->productLine($products['erp'], '1'),
                    $this->productLine($products['training'], '2'),
                ],
                $today,
                $validUntil,
                'fixed',
                '0',
                'Net 30',
                null,
                $taxRate,
                $numbers,
            );
            $transitions->execute($accepted, QuotationStatus::Submitted, $sales, null, [], '127.0.0.1');
            $transitions->execute($accepted, QuotationStatus::Approved, $manager, null, [], '127.0.0.1');
            $transitions->execute($accepted, QuotationStatus::Sent, $sales, null, [], '127.0.0.1');
            $transitions->execute($accepted, QuotationStatus::Accepted, $sales, 'PO klien diterima.', [], '127.0.0.1');

            // 7. Declined
            $declined = $this->createDraft(
                $sales,
                $customers['sumber'],
                [
                    $this->productLine($products['lisensi'], '10'),
                    $this->productLine($products['instalasi'], '1'),
                ],
                $today,
                $validUntil,
                'fixed',
                '0',
                'Net 14',
                null,
                $taxRate,
                $numbers,
            );
            $transitions->execute($declined, QuotationStatus::Submitted, $sales, null, [], '127.0.0.1');
            $transitions->execute($declined, QuotationStatus::Approved, $manager, null, [], '127.0.0.1');
            $transitions->execute($declined, QuotationStatus::Sent, $sales, null, [], '127.0.0.1');
            $transitions->execute($declined, QuotationStatus::Declined, $sales, 'Klien memilih vendor lain.', [], '127.0.0.1');

            // 8. Expired (valid_until yesterday, log actor NULL like scheduler)
            $expired = $this->createDraft(
                $sales,
                $customers['maju'],
                [
                    $this->productLine($products['konsultasi'], '8'),
                ],
                $pastDate,
                $yesterday,
                'fixed',
                '0',
                'Net 30',
                null,
                $taxRate,
                $numbers,
            );
            $transitions->execute($expired, QuotationStatus::Submitted, $sales, null, [], '127.0.0.1');
            $transitions->execute($expired, QuotationStatus::Approved, $manager, null, [], '127.0.0.1');
            $transitions->execute($expired, QuotationStatus::Sent, $sales, null, [], '127.0.0.1');
            $transitions->execute($expired, QuotationStatus::Expired, null, 'Kedaluwarsa otomatis.', [], null);

            // 9. Multi-page Approved (35 items)
            $multiPageItems = [];

            for ($i = 1; $i <= 35; $i++) {
                $productKey = array_keys($products)[($i - 1) % 6];
                $product = $products[$productKey];

                $multiPageItems[] = [
                    ...$this->productLine($product, (string) (($i % 3) + 1)),
                    'item_name' => $product->name.' #'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                    'description' => 'Spesifikasi item ke-'.$i.' untuk pengujian PDF multi-halaman.',
                ];
            }

            $multiPage = $this->createDraft(
                $sales,
                $customers['maju'],
                $multiPageItems,
                $today,
                $validUntil,
                'percentage',
                '5',
                'Net 30',
                null,
                $taxRate,
                $numbers,
            );
            $transitions->execute($multiPage, QuotationStatus::Submitted, $sales, null, [], '127.0.0.1');
            $transitions->execute($multiPage, QuotationStatus::Approved, $manager, null, [], '127.0.0.1');

            // 10. Revision chain root -> Rev1 -> Rev2
            $root = $this->createDraft(
                $sales,
                $customers['global'],
                [
                    $this->productLine($products['erp'], '1'),
                    $this->productLine($products['server'], '2'),
                ],
                $today,
                $validUntil,
                'percentage',
                '5',
                'Net 30',
                null,
                $taxRate,
                $numbers,
            );
            $transitions->execute($root, QuotationStatus::Submitted, $sales, null, [], '127.0.0.1');
            $transitions->execute($root, QuotationStatus::Approved, $manager, null, [], '127.0.0.1');

            $rev1 = $revisions->execute($root, $sales, '127.0.0.1');
            $transitions->execute($rev1, QuotationStatus::Submitted, $sales, null, [], '127.0.0.1');
            $transitions->execute($rev1, QuotationStatus::Approved, $manager, null, [], '127.0.0.1');

            $revisions->execute($rev1, $sales, '127.0.0.1');

            // 11. Clone accepted quotation to another Customer
            $clones->execute($accepted, $sales, $customers['global']->id, $today, '127.0.0.1');
        });
    }

    /**
     * @param  array<int, array{
     *     product_id: int|null,
     *     item_name: string,
     *     description: string|null,
     *     unit: string,
     *     quantity: numeric-string,
     *     unit_price: numeric-string,
     *     discount_type: string,
     *     discount_value: numeric-string,
     *     is_taxable: bool
     * }>  $items
     */
    private function createDraft(
        User $creator,
        Customer $customer,
        array $items,
        string $quotationDate,
        string $validUntil,
        string $discountType,
        string $discountValue,
        string $paymentTerms,
        ?string $termsAndConditions,
        string $taxRate,
        DocumentNumberGenerator $numbers,
    ): Quotation {
        $calculator = app(QuotationCalculatorService::class);
        $calculated = $calculator->calculate(
            $items,
            $discountType,
            $this->numericString($discountValue),
            $this->numericString($taxRate),
        );

        [$year, $month] = array_map('intval', explode('-', $quotationDate));

        $quotation = Quotation::create([
            'uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'created_by' => $creator->id,
            'approved_by' => null,
            'root_quotation_id' => null,
            'parent_quotation_id' => null,
            'quotation_number' => $numbers->next('QT', $year, $month),
            'revision_number' => 0,
            'is_latest' => true,
            'status' => QuotationStatus::Draft,
            'quotation_date' => $quotationDate,
            'valid_until' => $validUntil,
            'payment_terms' => $paymentTerms,
            'terms_and_conditions' => $termsAndConditions,
            'rejection_reason' => null,
            'subtotal' => $calculated['subtotal'],
            'discount_type' => $discountType,
            'discount_value' => $discountValue,
            'discount_amount' => $calculated['discount_amount'],
            'dpp_amount' => $calculated['dpp_amount'],
            'tax_rate' => $taxRate,
            'tax_amount' => $calculated['tax_amount'],
            'grand_total' => $calculated['grand_total'],
        ]);

        foreach ($items as $index => $item) {
            $quotation->items()->create([
                ...$item,
                'sort_order' => $index + 1,
                'discount_amount' => $calculated['items'][$index]['discount_amount'],
                'line_total' => $calculated['items'][$index]['line_total'],
            ]);
        }

        $quotation->logs()->create([
            'user_id' => $creator->id,
            'action' => 'created',
            'from_status' => null,
            'to_status' => QuotationStatus::Draft->value,
            'notes' => null,
            'ip_address' => '127.0.0.1',
        ]);

        return $quotation;
    }

    /**
     * @return array{
     *     product_id: int,
     *     item_name: string,
     *     description: string|null,
     *     unit: string,
     *     quantity: numeric-string,
     *     unit_price: numeric-string,
     *     discount_type: string,
     *     discount_value: numeric-string,
     *     is_taxable: bool
     * }
     */
    private function productLine(
        Product $product,
        string $quantity,
        string $discountType = 'fixed',
        string $discountValue = '0',
    ): array {
        return [
            'product_id' => $product->id,
            'item_name' => $product->name,
            'description' => $product->description,
            'unit' => $product->unit,
            'quantity' => $this->numericString($quantity),
            'unit_price' => $this->numericString((string) $product->base_price),
            'discount_type' => $discountType,
            'discount_value' => $this->numericString($discountValue),
            'is_taxable' => $product->is_taxable,
        ];
    }

    /**
     * @return array{
     *     product_id: null,
     *     item_name: string,
     *     description: string|null,
     *     unit: string,
     *     quantity: numeric-string,
     *     unit_price: numeric-string,
     *     discount_type: string,
     *     discount_value: numeric-string,
     *     is_taxable: bool
     * }
     */
    private function adHocLine(
        string $name,
        string $description,
        string $unit,
        string $quantity,
        string $unitPrice,
        string $discountType,
        string $discountValue,
        bool $isTaxable,
    ): array {
        return [
            'product_id' => null,
            'item_name' => $name,
            'description' => $description,
            'unit' => $unit,
            'quantity' => $this->numericString($quantity),
            'unit_price' => $this->numericString($unitPrice),
            'discount_type' => $discountType,
            'discount_value' => $this->numericString($discountValue),
            'is_taxable' => $isTaxable,
        ];
    }

    /**
     * @return numeric-string
     */
    private function numericString(string $value): string
    {
        if (! is_numeric($value)) {
            throw new \InvalidArgumentException('Nilai numerik tidak valid.');
        }

        return $value;
    }
}
