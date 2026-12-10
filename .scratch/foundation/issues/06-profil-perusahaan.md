# 06: Profil perusahaan

**What to build:** Admin dapat mengatur identitas perusahaan yang akan tercetak pada dokumen penawaran: kop surat, logo, rekening, template S&K, dan tarif PPN default. Nilai tersimpan sebagai satu baris dan disalin ke dokumen saat dokumen dibuat.

**Blocked by:** 03 — Matriks role dan permission

**Status:** ready-for-agent

- [ ] Halaman profil perusahaan menampilkan nilai saat ini kepada Admin
- [ ] Admin dapat mengubah nama, kode, NPWP, alamat, telepon, email, informasi rekening, dan template S&K
- [ ] Admin dapat mengunggah logo, menggantinya, dan menghapusnya; file lama dibersihkan saat diganti
- [ ] Tarif PPN default divalidasi 0–100 dengan pesan galat yang jelas
- [ ] Non-Admin mendapat 403; menu tidak muncul bagi mereka
- [ ] Data tetap satu baris (update, bukan insert baru)
- [ ] Feature test mencakup simpan sukses, validasi tarif, unggah/hapus logo, dan penolakan non-Admin
