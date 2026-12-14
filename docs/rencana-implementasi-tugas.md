# Rencana Implementasi Tugas — FR-01 s.d. FR-06

| Metadata | Keterangan |
| :--- | :--- |
| **Dokumen** | Rencana implementasi sesuai dokumen tugas |
| **Sumber tugas** | `materi/Microsoft Word - publish - Kebutuhan Fungsional Studi Kasus Manajemen Kearsipan.docx.pdf` |
| **Dasar audit** | [`audit-kesesuaian-tugas.md`](audit-kesesuaian-tugas.md) |
| **Pemilik** | Hans (Helgi Nur Allamsyah) & Salman Alfaridzi |
| **Versi** | 1.1 |
| **Status** | Tahap B dan C **selesai**; Tahap A dan D berjalan |
| **Changelog v1.1** | 2026-12-14: D-01 = gambar tanda tangan (tanpa kode); D-02 = hanya `mengundurkan_diri`/`dibatalkan`. FR-04 diperbaiki + 4 test. |
| **Changelog v1.0** | 2026-12-14: rencana minimal 4 tahap, 11 poin |
| **Tanggal** | 2026-12-14 |
| **Total bobot** | 11 (Hans 5, Salman 6) |

**Aturan utama.** Hanya **enam FR** pada tugas yang dikerjakan. Setiap tugas di bawah harus
menunjuk FR-01..FR-06. Pekerjaan yang tidak dapat menunjuk FR **tidak dikerjakan**.

**Lingkup di luar dokumen ini.** Klasifikasi/JRA, `is_locked`, level akses, secure viewer, dashboard
AP/AK, versi dokumen, pinjam arsip, berita acara, backup 3-2-1, 2FA, dan OCR **bukan** bagian tugas.
Semua itu ada di `rencana-implementasi-materi.md` yang statusnya *Superseded untuk lingkup tugas*.

---

## 1. Peta Tugas → FR

| Tahap | FR yang dilayani | Jenis | Pemilik | Bobot | Status |
| :---: | :--- | :--- | :---: | :---: | :--- |
| A | FR-01, FR-03, FR-05, FR-06 | Bukti & verifikasi (tanpa kode) | Salman | 3 | Berjalan |
| B | FR-04 | Perbaikan kode + test | Hans | 3 | **Selesai** |
| C | FR-02 | Keputusan + perubahan kecil bila disetujui | Hans | 2 | **Selesai** (tanpa kode) |
| D | FR-01..FR-06 | UAT & dokumen bukti | Salman | 3 | Berjalan |

---

## 2. Tahap A — Bukti untuk FR yang Sudah Terpenuhi

**Tujuan.** Membuktikan FR-01, FR-03, FR-05, dan FR-06 berjalan, tanpa menulis fitur baru.

**Pemilik:** Salman. **Bobot:** 3. **Menyentuh kode:** tidak.

### A.1 Bukti FR-01 — data peserta per angkatan

| Langkah | Bukti yang disimpan |
| :--- | :--- |
| Jalankan `php artisan test --filter=TrainingManagementTest` | Log 4 test lulus |
| Buka `/admin/participants`, cari NIK/nama/tahun/angkatan | Tangkapan layar hasil filter |
| Buka detail angkatan, tunjukkan daftar peserta, absensi, nilai | Tangkapan layar |
| Catat tabel sumber: `participants`, `enrollments`, `attendance` | Catatan singkat untuk laporan |

### A.2 Bukti FR-03 — verifikasi publik

| Langkah | Bukti yang disimpan |
| :--- | :--- |
| Jalankan `php artisan test --filter="CertificateVerificationTest|CertificateVerificationApiTest"` | Log 10 test lulus |
| Buka `/verify?nomor=PEL/2026/0001` | Tangkapan layar hasil "Valid" |
| Buka `/api/verify?nomor=PEL%2F2026%2F0001` | Salinan JSON |
| Periksa halaman tidak memuat NIK/email | Tangkapan layar bagian "Yang tidak ditampilkan" |

### A.3 Bukti FR-05 — laporan kelulusan

| Langkah | Bukti yang disimpan |
| :--- | :--- |
| Jalankan `php artisan test --filter=GraduationReportTest` | Log 4 test lulus |
| Buka `/admin/reports/graduation` | Tangkapan layar tabel rekap |
| Ekspor XLSX dan PDF | Berkas hasil + tangkapan layar unduhan |
| Periksa `audit_logs` memuat aksi `EXPORT` | Baris audit yang relevan |

### A.4 Bukti FR-06 — jejak penerbitan ulang

| Langkah | Bukti yang disimpan |
| :--- | :--- |
| Jalankan `php artisan test --filter="CertificateReissueTest|DatabaseConstraintTest"` | Log 13 test lulus |
| Buat satu permohonan reissue, setujui, proses | Tangkapan layar tiap status |
| Periksa `audit_logs` memuat `CREATE_REISSUE`, `APPROVE_REISSUE`, `REISSUE`, `REPLACE_CERTIFICATE` | Baris audit |
| Tunjukkan sertifikat lama `diganti` dan baru `aktif` | Tangkapan layar daftar sertifikat |

### A.5 Ringkasan bukti

Buat satu berkas `docs/bukti-tugas.md` (atau lampiran laporan) berisi:

- Daftar perintah test dan hasilnya.
- Tangkapan layar per FR.
- Tabel FR → bukti → status.
- Catatan bahwa FR-02 dan FR-04 menunggu Tahap B/C.

**Kriteria terima Tahap A.**

- Empat FR memiliki bukti test dan tangkapan layar.
- Tidak ada kode aplikasi yang diubah.
- Tidak ada fitur baru yang ditambahkan.

---

## 3. Tahap B — Perbaiki FR-04 (Peserta Tidak Aktif)

**Tujuan.** Retensi mencakup peserta yang **sudah lulus atau tidak aktif**, bukan hanya yang lulus.

**Pemilik:** Hans. **Bobot:** 3. **Menyentuh kode:** ya, terbatas pada satu command + satu test.

### B.1 Perilaku sekarang

`app/Console/Commands/ArchiveAlumni.php` → `eligibleAlumni()` mensyaratkan seluruh enrollment:

```text
status_pendaftaran = 'selesai' AND status_kelulusan = 'lulus'
```

Akibatnya peserta `mengundurkan_diri`, `dibatalkan`, dan `tidak_lulus` tidak pernah diarsipkan.
Setelah keputusan D-02, `tidak_lulus` memang **tetap** tidak diarsipkan (diperlakukan biasa).

### B.2 Perilaku yang diusulkan

Peserta dianggap memenuhi syarat bila memiliki minimal satu enrollment yang memenuhi salah satu
kondisi berikut, dan **tidak** memiliki enrollment yang masih berjalan:

| Status pendaftaran | Termasuk? | Catatan |
| :--- | :---: | :--- |
| `selesai` + `lulus` | Ya | Perilaku lama |
| `selesai` + `tidak_lulus` | **Tidak** | Diperlakukan biasa (keputusan D-02 A) |
| `mengundurkan_diri` | Ya | Tidak aktif |
| `dibatalkan` | Ya | Tidak aktif |
| `terdaftar` | Tidak | Masih berjalan |
| `aktif` | Tidak | Masih berjalan |

**Aturan cutoff tetap:** `batches.tanggal_selesai < now - retention_years`. Angkatan tanpa
`tanggal_selesai` tidak diproses.

### B.3 Perubahan teknis

| Berkas | Perubahan |
| :--- | :--- |
| `app/Console/Commands/ArchiveAlumni.php` | `eligibleAlumni()` menerima `selesai+lulus` **atau** `mengundurkan_diri`/`dibatalkan`; tetap mengecualikan peserta dengan enrollment `terdaftar`/`aktif`; `tidak_lulus` tidak diproses |
| `tests/Feature/AlumniRetentionTest.php` | 4 test baru: `withdrew` diarsipkan, `cancelled` diarsipkan, `failed` tidak diarsipkan, `active enrollment` tidak diarsipkan |
| `docs/prd/PRD_e-ARSIP.md` | KF-RET-02 diperjelas |
| `docs/prd/DATABASE_DESIGN_ERD.md` | Tidak ada perubahan skema |

**Jangan mengubah** `retention_policies` atau scheduler. Jangan menambah tabel.

**Status: Selesai 2026-12-14.** Implementasi ada di `ArchiveAlumni::eligibleAlumni()`; hasil:
`AlumniRetentionTest` 10 test lulus, seluruh suite 96 test lulus.

### B.4 Skenario uji

```gherkin
Scenario: Peserta mengundurkan diri terkena retensi
  Given peserta A memiliki enrollment berstatus mengundurkan_diri
  And angkatannya selesai 6 tahun lalu
  And kebijakan retensi 5 tahun aktif
  When perintah "retention:archive-alumni" dijalankan
  Then peserta A memiliki archived_at
  And storage_tier sesuai aksi kebijakan

Scenario: Peserta dengan kelas berjalan tidak diarsipkan
  Given peserta B memiliki satu enrollment selesai 6 tahun lalu
  And satu enrollment lain berstatus aktif
  When perintah "retention:archive-alumni" dijalankan
  Then peserta B tidak memiliki archived_at
```

**Kriteria terima Tahap B.**

- Test baru lulus; seluruh test lama tetap lulus.
- Peserta dengan enrollment aktif tidak tersentuh.
- Tidak ada perubahan pada sertifikat atau audit append-only.
- `composer lint:check` dan `php artisan test` hijau.

---

## 4. Tahap C — Putuskan dan Rapikan FR-02

**Tujuan.** Menetapkan tafsir "tanda tangan digital" dan, bila perlu, memperkuat bukti verifikasi
tanpa menambah modul baru.

**Pemilik:** Hans. **Bobot:** 2. **Status:** **Selesai 2026-12-14** — keputusan C-A, tidak ada kode.

### C.1 Keputusan yang harus diambil

| Opsi | Isi | Kode yang berubah |
| :--- | :--- | :--- |
| **C-A** | Tafsir fungsional: gambar tanda tangan pada PDF + verifikasi nomor/QR/hash sudah memenuhi FR-02 | Tidak ada |
| **C-B** | Tafsir fungsional diperkuat: tampilkan **nama dan jabatan penandatangan** pada hasil verifikasi publik | View publik + query |
| **C-C** | Tafsir kriptografis: integrasi TTE (BSrE/PSrE) | **Di luar lingkup** — perlu persetujuan baru |

**Keputusan (2026-12-14): C-A.** Tanda tangan cukup berupa gambar yang ditempel pada sertifikat;
verifikasi memakai nomor unik/QR dan hash. Tidak ada TTE dan tidak ada kode tambahan.

### C.2 Bila kelak memilih C-B (tidak dipakai)

| Berkas | Perubahan |
| :--- | :--- |
| `database/migrations/..._create_views_and_indexes.php` | **Jangan edit migrasi lama.** Buat migrasi baru yang mengganti view `v_public_certificate` dengan menambahkan `nama_penandatangan`, `jabatan_penandatangan` dari `certificate_templates` |
| `app/Http/Controllers/CertificateVerificationController.php` | Tidak berubah bila view sudah memuat kolom |
| `app/Http/Controllers/Api/CertificateVerificationController.php` | Tambahkan dua kolom pada respons JSON **hanya bila** disetujui (perubahan kontrak API) |
| `resources/views/verify/index.blade.php` | Tampilkan "Ditandatangani oleh" dan jabatan |
| `tests/Feature/CertificateVerificationTest.php` | Pastikan penandatangan tampil dan data pribadi tetap tidak tampil |

**Catatan penting.** Jangan menampilkan `file_hash` penuh ke publik; hash bukan pengganti tanda
tangan dan dapat disalahpahami. Jangan mengklaim "TTE" bila masih gambar.

**Kriteria terima Tahap C.**

- Keputusan C-A/C-B/C-C tercatat di `audit-kesesuaian-tugas.md` §9.
- Bila C-B: halaman verifikasi menampilkan penandatangan; NIK/email tetap tidak tampil.
- Bila C-C: dibuat dokumen lingkup baru sebelum implementasi.

---

## 5. Tahap D — UAT & Dokumen Bukti

**Tujuan.** Menutup tugas dengan bukti yang bisa diperiksa dosen.

**Pemilik:** Salman. **Bobot:** 3. **Menyentuh kode:** tidak.

### D.1 Skenario UAT

| # | Skenario | FR | Ekspektasi |
| :---: | :--- | :---: | :--- |
| 1 | Cari peserta lama berdasarkan NIK/nama/tahun | FR-01 | Data ditemukan < 1 menit |
| 2 | Buka detail angkatan, lihat absensi dan nilai | FR-01 | Data lengkap per peserta |
| 3 | Terbitkan sertifikat, cek nomor unik | FR-02 | Nomor unik; PDF memuat tanda tangan |
| 4 | Verifikasi nomor di halaman publik | FR-02, FR-03 | Hasil valid; data pribadi tidak tampil |
| 5 | Verifikasi QR dari PDF | FR-03 | Hasil valid |
| 6 | Panggil API verifikasi | FR-03 | JSON sesuai |
| 7 | Tunggu/atur retensi, jalankan scheduler | FR-04 | Peserta lulus/tidak aktif diarsipkan |
| 8 | Pulihkan peserta terarsip | FR-04 | Kembali aktif |
| 9 | Buka rekap kelulusan, ekspor XLSX/PDF | FR-05 | Berkas benar |
| 10 | Ajukan reissue, setujui, proses | FR-06 | Sertifikat pengganti; audit lengkap |
| 11 | Coba setujui reissue sebagai pengaju | FR-06 | Ditolak |
| 12 | Coba terbitkan dua sertifikat aktif | FR-02, FR-06 | Ditolak database |

### D.2 Dokumen yang dihasilkan

| Dokumen | Isi |
| :--- | :--- |
| `docs/bukti-tugas.md` | Tabel FR → bukti → status; perintah test; tangkapan layar |
| `docs/uat.md` | Perbarui skenario UAT dengan hasil FR-01..FR-06 |
| `docs/laporan-adpl.md` | Isi bagian implementasi & pengujian dengan bukti nyata |

**Kriteria terima Tahap D.**

- 12 skenario UAT dijalankan dan hasilnya dicatat.
- Semua FR punya bukti yang dapat diperiksa.
- Laporan menyebut dengan jujur batas FR-02 (gambar vs TTE).

---

## 6. Checklist Rilis Tugas

- [ ] Tahap A: bukti FR-01, FR-03, FR-05, FR-06 lengkap.
- [x] Tahap B: perbaikan FR-04 + 4 test lulus (2026-12-14).
- [x] Tahap C: keputusan FR-02 = C-A (gambar), tanpa kode (2026-12-14).
- [ ] Tahap D: 12 skenario UAT lulus.
- [x] `php artisan test` hijau — 96 test, 409 assertion.
- [x] `composer lint:check` hijau — 122 file.
- [ ] `npm run build` hijau (terakhir sukses; jalankan ulang sebelum penyerahan).
- [x] Tidak ada tabel/route baru di luar FR-01..FR-06.
- [x] `docs/rencana-implementasi-materi.md` tetap berstatus *Superseded* dan tidak dijadikan acuan pekerjaan.

---

## 7. Yang Tidak Dikerjakan (Tegas)

| Pekerjaan | Alasan |
| :--- | :--- |
| `archive_classifications`, JRA 3 level | Tidak ada FR yang meminta |
| `is_locked`, `status_siklus`, version control | Tidak ada FR yang meminta |
| Level akses SKKAAD, watermark, secure viewer | Tidak ada FR yang meminta |
| Dashboard AP/AK | Tidak ada FR yang meminta |
| `virtual_folders`, `record_loans`, out-guide | Tidak ada FR yang meminta |
| Berita acara, DPA, penyerahan arsip statis | Tidak ada FR yang meminta |
| Backup 3-2-1, 2FA, retensi log | Operasional, bukan kebutuhan tugas |
| OCR/full-text | Tidak ada FR yang meminta |
| TTE kriptografis | Hanya bila dosen menuntut tafsir B pada FR-02 |
