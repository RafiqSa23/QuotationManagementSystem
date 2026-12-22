# 01: QuotationCalculatorService

**What to build:** Service perhitungan Quotation yang menjadi satu-satunya sumber rumus §4.1 PRD dan `docs/database-schema.md` §2: `gross_line`, Discount baris (`percentage`/`fixed`), `line_total`, `subtotal`, Discount global, alokasi proporsional Discount global ke tiap baris berdasarkan `line_total`, `dpp_amount` hanya dari baris `is_taxable`, `tax_amount`, dan `grand_total`. Semua perhitungan memakai `BCMath` skala 4, lalu nilai uang yang disimpan dibulatkan _half-up_ ke 0 desimal (skala 4 dengan pecahan nol).

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

- [ ] Service menerima daftar item mentah (quantity, unit_price, discount_type, discount_value, is_taxable), Discount global (discount_type, discount_value), dan `tax_rate`
- [ ] Menghasilkan `line_total` dan `discount_amount` per baris, `subtotal`, `discount_amount` global, `dpp_amount`, `tax_amount`, `grand_total`
- [ ] Discount `percentage` dihitung dari `gross_line`/`subtotal`; Discount `fixed` memakai nilainya langsung
- [ ] Alokasi Discount global proporsional terhadap `line_total` tiap baris (contoh PRD: 1.000.000 kena PPN + 500.000 non-PPN, Discount global 150.000 → porsi 100.000/50.000, DPP 900.000, PPN 11% = 99.000, Grand Total 1.350.000)
- [ ] `subtotal = 0` tidak menyebabkan pembagian nol; seluruh porsi dan total menjadi 0
- [ ] Seluruh operasi angka memakai `BCMath` (tanpa float) dan hasil tersimpan dibulatkan _half-up_ ke 0 desimal
- [ ] Tes perilaku langsung untuk kasus numerik (pembulatan, proporsi lintas baris kena/tidak kena PPN, subtotal nol, persentase vs fixed, banyak baris) ada di `tests/Unit/`
- [ ] Tidak bergantung pada HTTP, database, atau model Eloquent
