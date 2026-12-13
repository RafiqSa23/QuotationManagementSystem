# Spec irisan 2: Master data pelanggan & produk

## Problem Statement

Aplikasi belum punya layar untuk mengelola pelanggan dan produk/jasa. Sales tidak bisa mencatat klien yang menjadi tanggung jawabnya, dan tidak ada katalog harga yang bisa dipakai Quotation Builder pada irisan berikutnya. Tanpa master data ini, pembuatan Quotation tidak mungkin dimulai.

## Solution

Dua modul master data sesuai MVP-02:

- **Pelanggan** — daftar dan form pelanggan dengan kepemilikan Sales Owner. Sales Executive mengelola klien miliknya sendiri; Sales Manager dan Admin mengelola semua pelanggan termasuk memindahkan kepemilikan; Director, Finance, dan Sales Admin hanya melihat.
- **Produk & Jasa** — katalog dengan SKU unik, tipe `goods`/`service`, satuan, harga jual standar, harga modal (HPP), status objek PPN, dan status aktif. Hanya Sales Manager dan Admin yang boleh mengubah katalog; role lain hanya melihat, dan HPP hanya tampil bagi role yang berhak.

Semua daftar dan form dapat dipakai langsung dari sidebar dan memberi umpan balik validasi yang jelas.

## User Stories

1. Sebagai Sales Executive, saya ingin melihat daftar pelanggan milik saya, supaya saya bisa memantau klien yang menjadi tanggung jawab saya.
2. Sebagai Sales Executive, saya ingin mencari pelanggan berdasarkan nama perusahaan, supaya saya cepat menemukan klien saat menyusun penawaran.
3. Sebagai Sales Executive, saya ingin menambah pelanggan baru, supaya klien baru tercatat dengan Sales Owner otomatis diri saya.
4. Sebagai Sales Executive, saya ingin mengubah data pelanggan milik saya, supaya informasi kontak dan alamat penagihan tetap akurat.
5. Sebagai Sales Executive, saya ingin menghapus pelanggan milik saya, supaya daftar tidak dipenuhi klien yang sudah tidak relevan.
6. Sebagai Sales Executive, saya ingin ditolak saat mencoba membuka pelanggan milik sales lain, supaya data klien antar-sales tetap terpisah.
7. Sebagai Sales Manager, saya ingin melihat seluruh pelanggan, supaya saya bisa mengawasi portofolio tim.
8. Sebagai Sales Manager, saya ingin menambah, mengubah, dan menghapus pelanggan siapa pun, supaya data tim tetap rapi saat sales cuti atau pindah.
9. Sebagai Sales Manager, saya ingin memindahkan kepemilikan pelanggan ke sales lain, supaya klien tetap terkelola saat ada rotasi tim.
10. Sebagai Admin, saya ingin mengelola seluruh pelanggan dan memindahkan kepemilikannya, supaya data master tetap benar saat ada koreksi.
11. Sebagai Director, saya ingin melihat seluruh pelanggan tanpa bisa mengubahnya, supaya saya bisa menilai cakupan pasar tanpa risiko mengubah data.
12. Sebagai Finance, saya ingin melihat data pelanggan termasuk NPWP dan termin pembayaran, supaya penagihan dan verifikasi pajak berjalan lancar.
13. Sebagai Sales Admin, saya ingin melihat daftar pelanggan, supaya saya bisa membantu menyusun draf penawaran.
14. Sebagai pengguna yang berhak, saya ingin melihat nama perusahaan, PIC, jabatan, email, telepon, NPWP, alamat penagihan, dan termin pembayaran bawaan dalam satu layar, supaya data pelanggan lengkap saat dibutuhkan.
15. Sebagai pengguna yang berhak, saya ingin pelanggan yang dihapus tidak muncul lagi di daftar, supaya daftar tetap bersih.
16. Sebagai pengguna yang berhak, saya ingin daftar pelanggan memberi tahu saat tidak ada data, supaya saya tidak bingung apakah halaman gagal memuat.
17. Sebagai Sales Manager, saya ingin melihat daftar produk dan jasa, supaya saya bisa memelihara katalog harga.
18. Sebagai Sales Manager, saya ingin menambah produk atau jasa baru dengan SKU unik, supaya setiap item punya kode yang tidak tertukar.
19. Sebagai Sales Manager, saya ingin mengubah produk atau jasa, supaya harga dan deskripsi mengikuti kondisi terbaru.
20. Sebagai Sales Manager, saya ingin menonaktifkan produk tanpa menghapusnya, supaya item lama tidak muncul di pilihan baru tetapi riwayat penawaran lama tetap aman.
21. Sebagai Sales Manager, saya ingin menghapus produk yang salah input, supaya katalog tidak dipenuhi data keliru.
22. Sebagai Sales Manager, saya ingin melihat dan mengatur harga modal (HPP), supaya saya bisa menjaga margin.
23. Sebagai Sales Executive, saya ingin melihat katalog produk dan jasa beserta harga jual, supaya saya bisa memilih item saat menyusun penawaran.
24. Sebagai Sales Executive, saya ingin harga modal tidak pernah terkirim ke halaman saya, supaya informasi HPP tidak bocor.
25. Sebagai Sales Admin, saya ingin melihat katalog tanpa harga modal, supaya saya bisa membantu menyiapkan draf tanpa melihat data sensitif.
26. Sebagai Director dan Finance, saya ingin melihat katalog termasuk HPP, supaya saya bisa memantau harga dan margin.
27. Sebagai pengguna, saya ingin setiap form menampilkan pesan galat per kolom, supaya saya tahu persis apa yang salah.
28. Sebagai pengguna, saya ingin item dengan SKU yang sudah dipakai ditolak, supaya tidak ada duplikasi kode.
29. Sebagai pengguna tanpa izin, saya ingin menu Pelanggan dan Produk disembunyikan dan akses langsungnya ditolak, supaya hak akses konsisten antara UI dan server.
30. Sebagai pengguna, saya ingin melihat status objek PPN dan status aktif produk di daftar, supaya saya bisa membedakan item yang dikenai pajak dan yang sudah tidak dipakai.
31. Sebagai pengguna, saya ingin daftar produk bisa disaring berdasarkan status aktif, supaya pencarian item cepat.
32. Sebagai pengguna, saya ingin satuan produk dibatasi pada pilihan yang disepakati (`pcs`, `unit`, `paket`, `mandays`), supaya data satuan konsisten.
33. Sebagai pengguna, saya ingin tipe produk dibatasi pada `goods` dan `service`, supaya katalog mudah dikelompokkan.
34. Sebagai pengguna, saya ingin perubahan data tersimpan tanpa menunggu dan memberi umpan balik sukses, supaya saya yakin data masuk.

## Implementation Decisions

- Satu seam pengujian: HTTP Inertia feature test, mengikuti pola `tests/Feature/Admin/UserManagementTest.php` (acting as user ber-role, assert status, assert props Inertia, assert database). Tidak ada unit test terpisah untuk policy karena perilakunya sudah terlihat lewat HTTP.
- Otorisasi memakai permission yang sudah ada (`customers.view.own`, `customers.view.all`, `customers.manage.own`, `customers.manage.all`, `customers.transfer`, `products.view`, `products.manage`, `products.view_cost`) ditegakkan lewat `CustomerPolicy` dan policy produk baru, bukan pengecekan peran langsung.
- Scoping kepemilikan pelanggan dilakukan di query daftar berdasarkan izin pengguna; Sales Executive hanya menerima baris dengan `sales_owner_id` miliknya.
- Sales Executive yang membuat pelanggan selalu menjadi Sales Owner-nya sendiri; Sales Manager/Admin boleh memilih owner saat membuat dan memindahkannya lewat aksi khusus.
- HPP (`cost_price`) tidak pernah dikirim ke frontend bila pengguna tidak punya `products.view_cost`; masking dilakukan di server, bukan disembunyikan di CSS.
- Validasi: `type` hanya `goods`/`service`; `unit` hanya `pcs`/`unit`/`paket`/`mandays`; `sku` unik di antara produk yang belum di-soft-delete; harga memakai `NUMERIC(19,4)` dengan validasi numerik non-negatif; email pelanggan opsional tetapi harus format email bila diisi.
- Kedua entitas memakai soft delete; pelanggan yang dihapus hilang dari daftar tetapi riwayat penawaran tetap merujuk barisnya.
- Produk punya `is_active` untuk menyembunyikan item dari pemilihan pada Quotation Builder nanti; penghapusan tetap tersedia untuk salah input.
- Menu sidebar Pelanggan dan Produk hanya tampil bila pengguna punya izin lihat terkait; akses langsung tanpa izin menghasilkan 403.
- Halaman daftar memakai pola tabel + dialog form yang sudah dipakai halaman manajemen user, dengan pencarian nama/SKU dan filter status aktif untuk produk.

## Testing Decisions

- Tes menguji perilaku yang terlihat pengguna lewat HTTP: status code, komponen Inertia yang dirender, props yang dikirim, isi database setelah aksi, dan pesan galat validasi.
- Modul yang diuji: daftar pelanggan (scoping SE vs role lain), tambah/ubah/hapus pelanggan, pindah kepemilikan, daftar produk dengan HPP tersembunyi, tambah/ubah/hapus/nonaktifkan produk, penolakan SKU duplikat, dan 403 untuk role tanpa izin.
- Prior art: `tests/Feature/Admin/UserManagementTest.php` (HTTP + Inertia assertions) dan `tests/Feature/Authorization/PolicyTest.php` (matriks izin), keduanya memakai PostgreSQL dan `RefreshDatabase`.

## Out of Scope

- Quotation Builder, kalkulasi harga, dan penomoran dokumen (irisan berikutnya).
- Harga khusus per pelanggan, diskon pelanggan, kategori produk, multi-satuan, konversi satuan.
- Import/export CSV atau Excel, integrasi pajak, dan sinkronisasi eksternal.
- Log aktivitas master data.
- Advokasi margin/approval berbasis HPP (ADV-01).

## Further Notes

- `Customer` dan `Product` beserta factory sudah ada dari tiket skema domain; irisan ini menambah lapisan HTTP, UI, dan policy produk.
- Data seed pelanggan/produk tidak wajib; bila ditambah, harus idempoten dan tidak mengganggu test.
- Setelah irisan ini selesai, dropdown pelanggan dan produk untuk Quotation Builder sudah tersedia.
