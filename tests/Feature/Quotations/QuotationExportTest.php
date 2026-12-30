<?php

use App\Enums\QuotationStatus;
use App\Models\CompanyProfile;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\LaravelPdf\Facades\Pdf;
use Spatie\LaravelPdf\PdfBuilder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    Storage::fake('public');
    Storage::disk('public')->put(
        'logos/logo.png',
        base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='),
    );

    $this->profile = CompanyProfile::create([
        'name' => 'PT Kop Surat',
        'code' => 'KOP',
        'npwp' => '12.345.678.9-012.000',
        'address' => 'Jl. Kop No. 1, Jakarta',
        'phone' => '+62 21 555 0101',
        'email' => 'kop@example.test',
        'logo_path' => 'logos/logo.png',
        'bank_account_info' => "Bank Contoh\nNo. Rekening 1234567890\nA/N PT Kop Surat",
        'default_terms' => 'Syarat default profil.',
        'default_tax_rate' => 11.00,
    ]);
});

function exportRoleUser(string $role): User
{
    $user = User::factory()->create();

    if ($role !== 'no-role') {
        $user->assignRole($role);
    }

    return $user;
}

/**
 * @param  array<string, mixed>  $attributes
 */
function exportQuotation(User $owner, array $attributes = []): Quotation
{
    static $sequence = 3000;
    $sequence++;

    return Quotation::factory()->create([
        'created_by' => $owner->id,
        'quotation_number' => sprintf('QT/2026/12/%04d', $sequence),
        'status' => QuotationStatus::Approved,
        'quotation_date' => '2026-12-20',
        'valid_until' => '2027-01-19',
        'payment_terms' => 'Net 30',
        'subtotal' => '1000000.0000',
        'discount_type' => 'fixed',
        'discount_value' => '0.0000',
        'discount_amount' => '0.0000',
        'dpp_amount' => '1000000.0000',
        'tax_rate' => '11.00',
        'tax_amount' => '110000.0000',
        'grand_total' => '1110000.0000',
        ...$attributes,
    ]);
}

function exportAddItem(Quotation $quotation, array $attributes = []): QuotationItem
{
    return QuotationItem::factory()->create([
        'quotation_id' => $quotation->id,
        'product_id' => null,
        'sort_order' => 1,
        'item_name' => 'Jasa Implementasi',
        'description' => 'Deskripsi item snapshot',
        'unit' => 'paket',
        'quantity' => '1.00',
        'unit_price' => '1000000.0000',
        'discount_type' => 'fixed',
        'discount_value' => '0.0000',
        'discount_amount' => '0.0000',
        'is_taxable' => true,
        'line_total' => '1000000.0000',
        ...$attributes,
    ]);
}

test('owner downloads an approved quotation as a valid PDF attachment with a filesystem-safe filename', function () {
    $owner = exportRoleUser('sales_executive');
    $quotation = exportQuotation($owner, [
        'quotation_number' => 'QT/2026/12/0001',
        'status' => QuotationStatus::Approved,
    ]);
    exportAddItem($quotation);

    $response = $this->actingAs($owner)
        ->get(route('quotations.export', ['quotation' => $quotation->uuid]));

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('Content-Disposition', 'attachment; filename="QT-2026-12-0001.pdf"');

    expect((string) $response->getContent())->toStartWith('%PDF');
});

test('archived approved and sent revisions export with the revision suffix in the filename', function (QuotationStatus $status) {
    $owner = exportRoleUser('sales_executive');
    $quotation = exportQuotation($owner, [
        'quotation_number' => 'QT/2026/12/0100-Rev1',
        'revision_number' => 1,
        'is_latest' => false,
        'status' => $status,
    ]);
    exportAddItem($quotation);

    $response = $this->actingAs($owner)
        ->get(route('quotations.export', ['quotation' => $quotation->uuid]));

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('Content-Disposition', 'attachment; filename="QT-2026-12-0100-Rev1.pdf"');

    expect((string) $response->getContent())->toStartWith('%PDF');
})->with([
    QuotationStatus::Approved,
    QuotationStatus::Sent,
]);

test('all roles with access can export approved and sent quotations they may view', function (string $role, bool $owns, QuotationStatus $status) {
    $actor = exportRoleUser($role);
    $owner = $owns ? $actor : exportRoleUser('sales_executive');
    $quotation = exportQuotation($owner, ['status' => $status]);
    exportAddItem($quotation);

    $response = $this->actingAs($actor)
        ->get(route('quotations.export', ['quotation' => $quotation->uuid]));

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    expect((string) $response->getContent())->toStartWith('%PDF');
})->with([
    ['sales_executive', true, QuotationStatus::Approved],
    ['sales_executive', true, QuotationStatus::Sent],
    ['sales_manager', false, QuotationStatus::Approved],
    ['sales_manager', false, QuotationStatus::Sent],
    ['admin', false, QuotationStatus::Approved],
    ['admin', false, QuotationStatus::Sent],
    ['director', false, QuotationStatus::Approved],
    ['director', false, QuotationStatus::Sent],
    ['finance', false, QuotationStatus::Approved],
    ['finance', false, QuotationStatus::Sent],
    ['sales_admin', true, QuotationStatus::Approved],
    ['sales_admin', true, QuotationStatus::Sent],
]);

test('sales executive and sales admin cannot export another owner quotation', function (string $role, QuotationStatus $status) {
    $actor = exportRoleUser($role);
    $owner = exportRoleUser('sales_executive');
    $quotation = exportQuotation($owner, ['status' => $status]);
    exportAddItem($quotation);

    $this->actingAs($actor)
        ->get(route('quotations.export', ['quotation' => $quotation->uuid]))
        ->assertForbidden();
})->with([
    ['sales_executive', QuotationStatus::Approved],
    ['sales_executive', QuotationStatus::Sent],
    ['sales_admin', QuotationStatus::Approved],
    ['sales_admin', QuotationStatus::Sent],
]);

test('quotations outside approved and sent statuses cannot be exported', function (QuotationStatus $status) {
    $owner = exportRoleUser('sales_executive');
    $quotation = exportQuotation($owner, ['status' => $status]);
    exportAddItem($quotation);

    $this->actingAs($owner)
        ->get(route('quotations.export', ['quotation' => $quotation->uuid]))
        ->assertForbidden();
})->with([
    QuotationStatus::Draft,
    QuotationStatus::Submitted,
    QuotationStatus::Rejected,
    QuotationStatus::Expired,
    QuotationStatus::Accepted,
    QuotationStatus::Declined,
]);

test('users without export permission are forbidden from exporting', function () {
    $owner = exportRoleUser('no-role');
    $quotation = exportQuotation($owner);
    exportAddItem($quotation);

    $this->actingAs($owner)
        ->get(route('quotations.export', ['quotation' => $quotation->uuid]))
        ->assertForbidden();
});

test('PDF contains company, customer, document, item, stored totals, bank, terms fallback, signature, and never cost price', function () {
    $owner = exportRoleUser('sales_executive');
    $customer = Customer::factory()->create([
        'sales_owner_id' => $owner->id,
        'company_name' => 'PT Pelanggan Sejahtera',
        'pic_name' => 'Budi Santoso',
        'pic_title' => 'Direktur',
        'email' => 'budi@pelanggan.test',
        'phone' => '+62 812 3456 7890',
        'npwp' => '98.765.432.1-098.000',
        'billing_address' => 'Jl. Pelanggan No. 9, Bandung',
    ]);
    $product = Product::factory()->create([
        'name' => 'Produk Mahal',
        'cost_price' => '777777.0000',
    ]);
    $quotation = Quotation::factory()->create([
        'customer_id' => $customer->id,
        'created_by' => $owner->id,
        'quotation_number' => 'QT/2026/12/0005-Rev2',
        'revision_number' => 2,
        'is_latest' => false,
        'status' => QuotationStatus::Sent,
        'quotation_date' => '2026-12-20',
        'valid_until' => '2027-01-19',
        'payment_terms' => 'DP 50%',
        'terms_and_conditions' => null,
        'subtotal' => '1234000.0000',
        'discount_type' => 'fixed',
        'discount_value' => '50000.0000',
        'discount_amount' => '50000.0000',
        'dpp_amount' => '900000.0000',
        'tax_rate' => '11.00',
        'tax_amount' => '99000.0000',
        'grand_total' => '8888888.0000',
    ]);
    exportAddItem($quotation, [
        'product_id' => $product->id,
        'item_name' => 'Item Snapshot Pertama',
        'description' => 'Deskripsi snapshot pertama',
        'unit' => 'paket',
        'quantity' => '2.00',
        'unit_price' => '600000.0000',
        'discount_amount' => '25000.0000',
        'is_taxable' => true,
        'line_total' => '1175000.0000',
    ]);
    exportAddItem($quotation, [
        'sort_order' => 2,
        'item_name' => 'Item Non PPN',
        'description' => null,
        'unit' => 'unit',
        'quantity' => '1.00',
        'unit_price' => '100000.0000',
        'discount_amount' => '0.0000',
        'is_taxable' => false,
        'line_total' => '100000.0000',
    ]);

    Pdf::fake();

    $this->actingAs($owner)
        ->get(route('quotations.export', ['quotation' => $quotation->uuid]))
        ->assertOk();

    Pdf::assertRespondedWithPdf(function (PdfBuilder $pdf) {
        $html = $pdf->getHtml();

        return $pdf->viewName === 'pdfs.quotation'
            && $pdf->format === 'a4'
            && $pdf->downloadName === 'QT-2026-12-0005-Rev2.pdf'
            && str_contains($html, 'data:image/')
            && str_contains($html, 'PT Kop Surat')
            && str_contains($html, '12.345.678.9-012.000')
            && str_contains($html, 'Jl. Kop No. 1, Jakarta')
            && str_contains($html, '+62 21 555 0101')
            && str_contains($html, 'kop@example.test')
            && str_contains($html, 'PT Pelanggan Sejahtera')
            && str_contains($html, 'Budi Santoso')
            && str_contains($html, 'Direktur')
            && str_contains($html, 'Jl. Pelanggan No. 9, Bandung')
            && str_contains($html, '98.765.432.1-098.000')
            && str_contains($html, 'budi@pelanggan.test')
            && str_contains($html, '+62 812 3456 7890')
            && str_contains($html, 'QT/2026/12/0005-Rev2')
            && str_contains($html, '20/12/2026')
            && str_contains($html, '19/01/2027')
            && str_contains($html, 'DP 50%')
            && str_contains($html, 'Sent')
            && str_contains($html, 'Item Snapshot Pertama')
            && str_contains($html, 'Deskripsi snapshot pertama')
            && str_contains($html, 'Item Non PPN')
            && str_contains($html, 'Non-PPN')
            && str_contains($html, 'Rp 600.000')
            && str_contains($html, 'Rp 1.175.000')
            && str_contains($html, 'Rp 1.234.000')
            && str_contains($html, 'Rp 50.000')
            && str_contains($html, 'Rp 900.000')
            && str_contains($html, '11.00%')
            && str_contains($html, 'Rp 99.000')
            && str_contains($html, 'Rp 8.888.888')
            && str_contains($html, 'Bank Contoh')
            && str_contains($html, 'Syarat default profil.')
            && str_contains($html, 'Tanda Tangan')
            && ! str_contains($html, '777.777')
            && ! str_contains($html, 'cost_price')
            && ! str_contains($html, 'HPP');
    });
});

test('PDF falls back to the company default terms when the quotation has no terms', function () {
    $owner = exportRoleUser('sales_executive');
    $quotation = exportQuotation($owner, ['terms_and_conditions' => '']);
    exportAddItem($quotation);

    Pdf::fake();

    $this->actingAs($owner)
        ->get(route('quotations.export', ['quotation' => $quotation->uuid]))
        ->assertOk();

    Pdf::assertRespondedWithPdf(fn (PdfBuilder $pdf) => str_contains($pdf->getHtml(), 'Syarat default profil.'));
});

test('quotation terms replace the profile default terms when present', function () {
    $owner = exportRoleUser('sales_executive');
    $quotation = exportQuotation($owner, ['terms_and_conditions' => 'Syarat khusus dokumen.']);
    exportAddItem($quotation);

    Pdf::fake();

    $this->actingAs($owner)
        ->get(route('quotations.export', ['quotation' => $quotation->uuid]))
        ->assertOk();

    Pdf::assertRespondedWithPdf(function (PdfBuilder $pdf) {
        $html = $pdf->getHtml();

        return str_contains($html, 'Syarat khusus dokumen.')
            && ! str_contains($html, 'Syarat default profil.');
    });
});

test('detail page exposes canExport true for exportable quotations and roles', function (string $role, bool $owns, QuotationStatus $status, bool $isLatest) {
    $actor = exportRoleUser($role);
    $owner = $owns ? $actor : exportRoleUser('sales_executive');
    $quotation = exportQuotation($owner, [
        'status' => $status,
        'is_latest' => $isLatest,
        'revision_number' => $isLatest ? 0 : 1,
    ]);
    exportAddItem($quotation);

    $this->actingAs($actor)
        ->get(route('quotations.show', ['quotation' => $quotation->uuid]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('quotations/show')
            ->where('canExport', true)
            ->missing('quotation.items.0.cost_price')
        );
})->with([
    ['sales_executive', true, QuotationStatus::Approved, true],
    ['sales_executive', true, QuotationStatus::Sent, true],
    ['sales_executive', true, QuotationStatus::Approved, false],
    ['sales_manager', false, QuotationStatus::Approved, true],
    ['admin', false, QuotationStatus::Sent, true],
    ['director', false, QuotationStatus::Approved, true],
    ['finance', false, QuotationStatus::Sent, true],
    ['sales_admin', true, QuotationStatus::Approved, true],
]);

test('detail page exposes canExport false for non exportable statuses', function (QuotationStatus $status) {
    $owner = exportRoleUser('sales_executive');
    $quotation = exportQuotation($owner, ['status' => $status]);

    $this->actingAs($owner)
        ->get(route('quotations.show', ['quotation' => $quotation->uuid]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('quotations/show')
            ->where('canExport', false)
        );
})->with([
    QuotationStatus::Draft,
    QuotationStatus::Submitted,
    QuotationStatus::Rejected,
    QuotationStatus::Expired,
    QuotationStatus::Accepted,
    QuotationStatus::Declined,
]);
