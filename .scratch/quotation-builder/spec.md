# Spec irisan 3: Quotation Builder (Fase 3)

## Problem Statement

Master data pelanggan dan produk sudah tersedia, tetapi pengguna belum bisa membuat dokumen Quotation. Sales masih harus menyusun penawaran di luar sistem, sehingga penomoran, perhitungan diskon proporsional, DPP, PPN, dan snapshot harga tidak tercatat seragam. Tanpa layar Quotation Builder dan mesin hitung yang tepercaya, siklus persetujuan, revisi, dan PDF di fase berikutnya tidak bisa dimulai.

## Solution

Modul Quotation Builder sesuai MVP-03 dan MVP-04 (bagian penomoran):

- **Daftar Quotation** — pengguna melihat Quotation yang boleh diakses sesuai `QuotationPolicy` (Sales Executive dan Sales Admin hanya miliknya; Sales Manager, Admin, Director, dan Finance seluruh data).
- **Builder** — Sales Executive, Sales Manager, Admin, dan Sales Admin membuat serta mengubah Draft Quotation: header (Customer, tanggal, `valid_until`, termin pembayaran, S&K), baris item dari katalog aktif atau item ad-hoc (snapshot), Discount baris dan Discount global, PPN otomatis dari tarif default perusahaan.
- **Perhitungan server** — seluruh angka dihitung ulang di server memakai `BCMath` dan dibulatkan _half-up_ ke 0 desimal saat disimpan; angka kiriman klien tidak dipercaya. Preview di browser hanya bantuan tampilan.
- **Penomoran** — nomor `QT/YYYY/MM/NNNN` diterbitkan sekali saat Draft dibuat, unik per periode WIB, dengan penguncian baris `document_sequences` (`SELECT … FOR UPDATE`).

Halaman memakai pola Inertia + shadcn/ui seperti modul pelanggan dan produk, memakai helper Wayfinder, dan memberi pesan galat per kolom.

## User Stories

1. Sebagai Sales Executive, saya ingin melihat daftar Quotation milik saya, supaya saya bisa memantau penawaran yang sedang saya kerjakan.
2. Sebagai Sales Manager, saya ingin melihat seluruh Quotation tim, supaya saya bisa meninjau aktivitas penawaran.
3. Sebagai Admin, saya ingin melihat seluruh Quotation, supaya saya bisa membantu koreksi data.
4. Sebagai Director dan Finance, saya ingin melihat seluruh Quotation tanpa bisa mengubahnya, supaya saya bisa memantau nilai penawaran.
5. Sebagai Sales Admin, saya ingin melihat draf Quotation yang saya buat, supaya saya bisa membantu Sales menyiapkan penawaran.
6. Sebagai Sales Executive, saya ingin membuat Draft Quotation baru dan langsung mendapat nomor `QT/YYYY/MM/NNNN`, supaya setiap penawaran punya identitas resmi sejak awal.
7. Sebagai Sales Executive, saya ingin memilih Customer dari daftar pelanggan yang boleh saya lihat, supaya saya tidak bisa memakai pelanggan milik sales lain.
8. Sebagai Sales Manager dan Admin, saya ingin memilih Customer mana pun yang belum dihapus, supaya saya bisa membuat draf atas nama tim.
9. Sebagai Sales Admin, saya ingin membuat Draft Quotation atas nama saya sendiri dengan Customer yang bisa saya lihat, supaya saya bisa menyiapkan draf untuk ditindaklanjuti.
10. Sebagai pengguna builder, saya ingin termin pembayaran terisi dari `default_payment_terms` Customer dan S&K terisi dari `default_terms` profil perusahaan saat memilih/membuat draf, supaya saya tidak mengetik ulang data bawaan.
11. Sebagai pengguna builder, saya ingin mengisi tanggal penawaran dan `valid_until`, supaya masa berlaku penawaran tercatat.
12. Sebagai pengguna builder, saya ingin `valid_until` ditolak bila lebih awal dari tanggal penawaran, supaya dokumen tidak terbit dengan masa berlaku tidak masuk akal.
13. Sebagai pengguna builder, saya ingin menambah dan menghapus baris item, supaya rincian penawaran sesuai kebutuhan.
14. Sebagai pengguna builder, saya ingin memilih produk dari katalog aktif dan otomatis mengisi nama, deskripsi, satuan, harga jual standar, dan status objek PPN sebagai snapshot, supaya item cepat ditambahkan dan riwayat tidak berubah saat katalog berubah.
15. Sebagai pengguna builder, saya ingin produk nonaktif atau terhapus tidak muncul di pilihan item baru, supaya katalog lama tidak mengotori penawaran baru.
16. Sebagai pengguna builder, saya ingin item yang sudah ada pada Draft tetap tampil walau produknya kemudian dinonaktifkan, supaya isi dokumen tidak hilang.
17. Sebagai pengguna builder, saya ingin menambah item ad-hoc tanpa `product_id` dengan mengetik nama, satuan, harga satuan, dan status PPN sendiri, supaya item yang tidak ada di katalog tetap bisa ditawarkan.
18. Sebagai pengguna builder, saya ingin memberi Discount per baris bertipe `percentage` atau `fixed`, supaya negosiasi per item tercatat.
19. Sebagai pengguna builder, saya ingin memberi Discount global bertipe `percentage` atau `fixed`, supaya potongan tingkat dokumen tercatat.
20. Sebagai pengguna builder, saya ingin melihat Subtotal, Discount, DPP, PPN, dan Grand Total yang dihitung ulang langsung saat saya mengubah baris atau Discount, supaya saya tahu hasil akhir sebelum menyimpan.
21. Sebagai Sales Executive, saya ingin `cost_price` tidak pernah dikirim ke halaman builder saya, supaya HPP tidak bocor ke peran tanpa `products.view_cost`.
22. Sebagai pengguna builder, saya ingin PPN hanya dihitung dari baris `is_taxable` setelah porsi Discount global, supaya hasil pajak sesuai aturan bisnis.
23. Sebagai pengguna builder, saya ingin Discount global dialokasikan proporsional ke setiap baris berdasarkan `line_total`, supaya DPP dan Grand Total adil antar-barish.
24. Sebagai pengguna builder, saya ingin tarif PPN disalin dari `company_profiles.default_tax_rate` saat Draft dibuat, supaya perubahan pengaturan pajak kemudian tidak mengubah dokumen lama.
25. Sebagai pengguna builder, saya ingin menyimpan Draft lengkap dengan satu klik dan mendapat umpan balik sukses, supaya saya yakin data masuk.
26. Sebagai pengguna builder, saya ingin mengubah Draft milik saya (atau draf apa pun sebagai Sales Manager/Admin) sebelum diajukan, supaya kesalahan bisa diperbaiki.
27. Sebagai pengguna builder, saya ingin setiap perubahan Draft menghitung ulang seluruh total dan mengganti daftar baris secara utuh, supaya tidak ada baris lama yatim atau total basi.
28. Sebagai pengguna builder, saya ingin setiap form menampilkan pesan galat per kolom (SKU bukan urusan builder, melainkan Customer, tanggal, termin, item, quantity, harga, Discount), supaya saya tahu persis apa yang salah.
29. Sebagai Sales Executive, saya ingin mendapat 403 saat mencoba membuka atau mengubah Draft milik sales lain, supaya data penawaran antar-sales tetap terpisah.
30. Sebagai Director dan Finance, saya ingin mendapat 403 saat mencoba membuat atau mengubah Quotation, supaya peran lihat-saja tidak bisa mengubah dokumen.
31. Sebagai Sales Admin, saya ingin tidak bisa mengubah Quotation yang sudah bukan Draft, supaya draf yang sudah diajukan tidak berubah diam-diam.
32. Sebagai Sales Manager dan Admin, saya ingin dokumen bernomor urut tanpa duplikasi walau dua Draft dibuat bersamaan, supaya tidak ada tabrakan nomor.
33. Sebagai pengguna, saya ingin melihat halaman detail Quotation berisi header, daftar item snapshot, seluruh total, dan status, supaya saya bisa memeriksa dokumen tanpa membuka form edit.
34. Sebagai pengguna, saya ingin menu Quotation muncul di sidebar hanya bagi pengguna yang berhak melihat Quotation, supaya hak akses konsisten antara UI dan server.
35. Sebagai pengguna, saya ingin daftar Quotation memberi tahu saat tidak ada data, supaya saya tidak bingung apakah halaman gagal memuat.

## Implementation Decisions

- **Ruang lingkup**: hanya pembuatan, pengubahan, penampilan, dan daftar Draft Quotation beserta mesin hitung dan penomoran. Transisi status, revisi, clone, kedaluwarsa, dan PDF berada di irisan berikutnya.
- **Model & tabel**: memakai tabel yang sudah ada (`quotations`, `quotation_items`, `document_sequences`, `quotation_logs`, `company_profiles`) tanpa perubahan skema. `quotations.uuid` menjadi ID publik pada URL.
- **Modul baru**:
    - `QuotationCalculatorService` — satu-satunya tempat rumus §4.1 PRD dan contoh di `docs/database-schema.md` §2. Masukan: daftar item mentah (quantity, unit_price, discount_type, discount_value, is_taxable) + Discount global (discount_type, discount_value) + tax_rate. Keluaran: `line_total` dan `discount_amount` per baris, `subtotal`, `discount_amount` global, `dpp_amount`, `tax_amount`, `grand_total`. Semua `BCMath` skala 4, lalu tiap nilai uang yang disimpan dibulatkan _half-up_ ke 0 desimal (disimpan pada skala 4 dengan pecahan nol).
    - `DocumentNumberGenerator` — menerbitkan `QT/YYYY/MM/NNNN` dari `prefix`, `year`, `month` periode tanggal dokumen (`quotation_date`, kalender WIB), mengambil/menaikkan baris `document_sequences` dengan `SELECT … FOR UPDATE` di dalam transaksi yang sama dengan insert Quotation. Format 4 digit nol-terdepan; periode berbeda mulai dari `0001`. Revisi tidak memakai generator ini.
- **Rumus & validasi angka**:
    - `gross_line = unit_price × quantity`; `discount_amount` baris = `percentage ? gross_line × discount_value / 100 : discount_value`.
    - `line_total = gross_line − discount_amount`.
    - `subtotal = Σ line_total`; Discount global = `percentage ? subtotal × discount_value / 100 : discount_value`.
    - `share_i = discount_amount_global × line_total_i / subtotal` (bila `subtotal = 0`, seluruh share `0`).
    - `dpp_amount = Σ (line_total_i − share_i)` untuk baris `is_taxable = true`; `tax_amount = dpp_amount × tax_rate / 100`; `grand_total = Σ (line_total_i − share_i) + tax_amount`.
    - Validasi: `quantity` numerik > 0 (maks 2 desimal), `unit_price` numerik ≥ 0, `discount_value` numerik ≥ 0, `discount_type` ∈ `percentage`/`fixed`; Discount `percentage` ≤ 100; Discount `fixed` baris tidak boleh melebihi `gross_line`; Discount `fixed` global tidak boleh melebihi `subtotal`. Pesan galat per kolom; pelanggaran batas ditolak validasi, bukan menghasilkan nilai negatif.
- **Snapshot item**: setiap baris menyimpan `product_id` (nullable), `item_name`, `description`, `unit`, `unit_price`, `is_taxable` yang diambil dari produk saat dipilih atau diketik manual untuk item ad-hoc. Perubahan katalog setelah item masuk tidak mengubah snapshot. `sort_order` mengikuti urutan kiriman klien.
- **Katalog pada Builder**: pilihan produk hanya produk belum terhapus dan `is_active = true`; props katalog tidak memuat `cost_price`.
- **Header & default**: `customer_id` wajib ada, belum di-soft-delete, dan boleh dilihat pengguna sesuai scoping pelanggan (`CustomerPolicy`). `quotation_date` dan `valid_until` wajib tanggal valid dengan `valid_until >= quotation_date`. `payment_terms` wajib (diisi awal dari `default_payment_terms` Customer). `terms_and_conditions` opsional (diisi awal dari `default_terms` profil perusahaan). `tax_rate` disalin dari `company_profiles.default_tax_rate` saat Draft dibuat dan tidak dibaca ulang saat update. `quotation_date` boleh menyimpang dari tanggal hari ini; periode nomor mengikuti `quotation_date`.
- **Kepemilikan & otorisasi**: otorisasi lewat `QuotationPolicy` yang sudah ada (`create`, `update`, `view`, `export`). `created_by` diisi user pembuat. Sales Executive dan Sales Admin hanya membuat/mengubah miliknya (`quotations.manage.own`); Sales Manager dan Admin semua Draft (`quotations.manage.all`); Director dan Finance tidak boleh membuat/mengubah. Peran tanpa izin lihat mendapat 403 pada daftar/detail/edit; menu sidebar memakai shared prop izin lihat Quotation (`canViewQuotations`).
- **Persistensi**: `store` membuat Quotation + baris + log `created`/`updated` dalam satu transaksi dengan nomor dari generator; `update` hanya untuk Draft, mengganti seluruh baris item dan menghitung ulang total, menulis log `updated`; `destroy` Draft tidak disediakan pada irisan ini.
- **Integritas angka**: total, `discount_amount`, `line_total`, `tax_rate` dihitung server dan nilai total dari request diabaikan; `quotation_number` dan `status=draft` diisi server.
- **Routing & halaman**: daftar Quotation, form tambah, form ubah Draft, dan halaman detail read-only; seluruh URL memakai `uuid`. Form builder menampilkan Customer, header, baris item dinamis, input Discount, ringkasan total live (mengikuti rumus yang sama di sisi klien untuk preview), dan tombol simpan. Halaman detail menampilkan snapshot item dan total tersimpan.
- **Log**: aksi `created` dan `updated` dicatat di `quotation_logs` dengan `user_id` pelaku dan `ip_address` request.

## Testing Decisions

- **Seam utama**: HTTP Inertia feature test (Pest, PostgreSQL, `RefreshDatabase`) — status code, redirect, props Inertia, isi database setelah aksi, dan pesan galat validasi. Ini menutup perilaku yang terlihat pengguna untuk daftar, simpan, ubah, scoping kepemilikan, snapshot, penomoran, dan total tersimpan. Prior art: `tests/Feature/Admin/UserManagementTest.php`, `tests/Feature/Customers/`, `tests/Feature/Products/`.
- **Seam kedua (khusus kalkulasi)**: tes perilaku langsung terhadap `QuotationCalculatorService` di `tests/Unit/` untuk tabel kasus numerik (pembulatan _half-up_, proporsi diskon lintas baris kena/tidak kena PPN, subtotal nol, persentase vs fixed), karena banyaknya kombinasi angka lebih jelas diuji di sana; integrasinya ke HTTP tetap diuji lewat simpan/ubah Draft. Prior art: `tests/Unit/QuotationStatusTest.php`.
- **Penomoran**: diuji lewat HTTP (nomor urut per bulan `quotation_date`, reset bulan/tahun baru, revisi tidak lewat fase ini) dan perilaku generator saat periode sudah ada/belum ada; isolasi transaksi diuji dengan memastikan nomor unik tidak berubah saat dua permintaan berurutan.
- **Yang tidak diuji terpisah**: policy tidak punya unit test sendiri; denyut 403 dan izin diuji lewat HTTP. Tampilan React tidak diuji unit; perilakunya dibuktikan lewat props Inertia dan build/typecheck.
- **Cakupan wajib**: 6 role pada daftar/detail/create/update, batas kepemilikan SE/Sales Admin, 403 tanpa izin, validasi header/item/Discount, snapshot produk & ad-hoc, produk nonaktif tidak muncul di pilihan, penomoran otomatis, rekalkulasi server (nilai total klien palsu diabaikan), dan `cost_price` absen dari props builder.

## Out of Scope

- Submit, approve/reject, sent, accepted/declined, revision `-RevN`, clone, scheduler Expired, dan seluruh aksi transisi status (irisan 4).
- Export PDF dan verifikasi akhir (irisan 5).
- Approval bertingkat, batas diskon berbasis peran/nilai, dan margin HPP (ADV-01).
- Penghapusan Quotation/Draft, soft delete Quotation, arsip otomatis, dan pengiriman email/WhatsApp (ADV-02).
- Log aktivitas lintas dokumen/dashboard dan halaman audit global.
- Perubahan skema database dan master data pelanggan/produk.

## Further Notes

- Semua istilah kode mengikuti `GLOSSARY.md`: `Quotation`, `Revision`, `Root Quotation`, `Parent Quotation`, `Clone`, `Subtotal`, `Discount`, `DPP`, `PPN`, `Grand Total`, `HPP`, `Draft`, `Submitted`, `Approved`, `Rejected`, `Sent`, `Accepted`, `Declined`, `Expired`, `Creator`.
- Enum `QuotationStatus` dan `QuotationPolicy` sudah ada dari fondasi dan dipakai tanpa menduplikasi aturan peran di controller.
- Halaman builder harus dibangun (`npm run build`) sebelum feature test yang merender halaman baru, dan Wayfinder perlu digenerate ulang setelah route ditambah.
- Spec ini adalah spec pertama dari tiga spec sisa MVP; kelanjutannya ada di `.scratch/quotation-lifecycle/spec.md` dan `.scratch/quotation-delivery/spec.md`.
