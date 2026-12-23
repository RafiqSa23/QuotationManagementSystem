# 04: Diskon baris/global, kalkulasi proporsional, dan preview live

**What to build:** Builder mendukung Discount per baris dan Discount global bertipe `percentage` atau `fixed`. Server menghitung ulang seluruh angka memakai `BCMath` skala 4, membulatkan nilai uang yang disimpan _half-up_ ke 0 desimal, mengalokasikan Discount global proporsional terhadap `line_total` tiap baris, dan menghitung PPN hanya dari baris `is_taxable` setelah porsi Discount global. Form menampilkan preview live Subtotal, Discount, DPP, PPN, dan Grand Total yang mengikuti rumus server. Validasi menolak angka negatif dan batas diskon yang melampaui nilai.

**Blocked by:** 03 — Builder katalog produk dan baris item dinamis

**Status:** done

- [x] Discount baris bertipe `percentage` atau `fixed`; `discount_amount` baris = persentase dari `gross_line` atau nilai fixed; `line_total = gross_line − discount_amount`
- [x] Discount global bertipe `percentage` atau `fixed`; persentase dari `subtotal`, fixed memakai nilainya langsung
- [x] Porsi Discount global per baris = `discount_global × line_total_i / subtotal`; bila `subtotal = 0` seluruh porsi dan total menjadi 0 tanpa pembagian nol
- [x] `dpp_amount` = jumlah `(line_total_i − share_i)` hanya untuk baris `is_taxable`; `tax_amount = dpp_amount × tax_rate / 100`; `grand_total = jumlah seluruh (line_total_i − share_i) + tax_amount`
- [x] Seluruh operasi angka memakai `BCMath` tanpa float; hasil uang yang disimpan dibulatkan _half-up_ ke 0 desimal (skala 4 dengan pecahan nol)
- [x] Validasi: `discount_type` ∈ `percentage`/`fixed`, `discount_value` ≥ 0, persentase ≤ 100, Discount fixed baris ≤ `gross_line`, Discount fixed global ≤ `subtotal`; pelanggaran ditolak validasi per kolom
- [x] Preview live di form memperbarui Subtotal, Discount, DPP, PPN, dan Grand Total saat baris/Discount berubah, mengikuti rumus yang sama dengan server
- [x] Total dan `discount_amount` selalu dihitung ulang server saat simpan; angka kiriman klien diabaikan
- [x] Unit test perilaku `QuotationCalculatorService` di `tests/Unit/` mencakup contoh PRD (1.000.000 kena PPN + 500.000 non-PPN, Discount global 150.000 → porsi 100.000/50.000, DPP 900.000, PPN 11% 99.000, Grand Total 1.449.000), pembulatan half-up, persentase vs fixed, subtotal nol, dan banyak baris
- [x] Feature test HTTP (Pest, PostgreSQL) mencakup simpan Draft dengan diskon baris/global, validasi batas diskon, total tersimpan sesuai kalkulasi, dan total klien palsu diabaikan
- [x] `npm run build`, `npm run types:check`, dan `npm run check` bersih

## Comments

- `QuotationCalculatorService` menjadi satu-satunya mesin rumus server: seluruh pipeline dihitung `BCMath` skala 4, lalu nilai uang tersimpan (`discount_amount`, `line_total`, `subtotal`, `dpp_amount`, `tax_amount`, `grand_total`) dibulatkan _half-up_ ke 0 desimal dalam skala 4; alokasi Discount global proporsional dengan guard `subtotal = 0`.
- Validasi tipe/enum, angka negatif, dan persentase >100 ditangani rule request; batas Discount fixed baris/global divalidasi di service dan dilempar sebagai `ValidationException` per kolom (`items.N.discount_value`, `discount_value`).
- Preview form memakai aritmetika fixed-point `BigInt` skala 4 (truncation dan half-up yang sama dengan `BCMath`) dan prop `taxRate` dari profil perusahaan; total server tetap otoritatif.
- Contoh di `docs/database-schema.md` §2 dikoreksi dari `1.350.000` menjadi `1.449.000` (`1.500.000 − 150.000 + 99.000`) mengikuti rumus §4.1 PRD.
- Verifikasi akhir: 224 test / 1915 assertions lulus, Pint/PHPStan/tsc/`vp check`/build bersih.
