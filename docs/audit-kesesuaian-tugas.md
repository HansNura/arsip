# Audit Kesesuaian Tugas — Kebutuhan Fungsional Manajemen Kearsipan

| Metadata | Keterangan |
| :--- | :--- |
| **Jenis dokumen** | Audit kesesuaian (read-only terhadap kode) |
| **Sumber tugas** | `materi/Microsoft Word - publish - Kebutuhan Fungsional Studi Kasus Manajemen Kearsipan.docx.pdf` |
| **Sumber materi** | `materi/Part 1.pdf` s.d. `Part 8.pdf` |
| **Objek audit** | Aplikasi e-ARSIP (branch `main`, working tree 2026-12-14) |
| **Versi** | 1.1 |
| **Status** | **Selesai diaudit + keputusan diterima** — FR-04 diperbaiki, FR-02 ditegaskan tanpa TTE |
| **Kesimpulan** | **6 dari 6 FR terpenuhi**; rencana 9 tahap tetap **di luar lingkup tugas** |
| **Changelog v1.1** | 2026-12-14: keputusan D-01 = gambar tanda tangan (tanpa TTE); D-02 = hanya `mengundurkan_diri` dan `dibatalkan`. FR-04 diperbaiki + 4 test baru. FR-02 dinyatakan terpenuhi. |
| **Changelog v1.0** | 2026-12-14: audit awal — 4 FR terpenuhi, FR-04 sebagian, FR-02 perlu klarifikasi |

---

## 1. Isi Tugas yang Sebenarnya

Dokumen tugas hanya memuat **satu skenario** dan **enam kebutuhan fungsional**. Tidak ada
instruksi lain di dalam PDF (tidak ada perintah membuat klasifikasi, JRA, peminjaman, berita acara,
OCR, atau backup).

**Skenario:** Bagian HR sebuah perusahaan memverifikasi apakah pelamar benar lulus pelatihan tahun
2021. Staf lembaga kursus sulit menemukan arsip fisik angkatan itu dan ragu terhadap format
sertifikat yang berbeda.

**Kebutuhan fungsional yang dinilai:**

| Kode | Kategori | Masalah | Kebutuhan (solusi) |
| :--- | :--- | :--- | :--- |
| **FR-01** | Klasifikasi | Staf sulit menemukan data peserta lama dengan cepat | Sistem menyimpan data peserta (pendaftaran, kehadiran, nilai) per angkatan/kelas agar mudah ditelusuri |
| **FR-02** | Otentisitas | Sertifikat sulit dipastikan keasliannya saat diverifikasi | Sistem menerbitkan sertifikat dengan nomor unik dan tanda tangan digital yang bisa diverifikasi |
| **FR-03** | Kontrol Akses | Pihak luar tidak punya cara cepat memverifikasi | Sistem menyediakan halaman publik untuk mengecek keaslian sertifikat memakai nomor uniknya |
| **FR-04** | Retensi | Tidak jelas berapa lama data peserta lama harus disimpan | Sistem menerapkan aturan masa simpan untuk data peserta yang sudah lulus/tidak aktif |
| **FR-05** | Klasifikasi | Lembaga kesulitan menyusun laporan kelulusan | Sistem membuat laporan rekap kelulusan per program/periode secara otomatis |
| **FR-06** | Jejak Audit | Berisiko ada sertifikat duplikat yang disalahgunakan | Sistem mencatat setiap kali sertifikat diterbitkan ulang (bila ada permintaan duplikat yang sah) |

**Batas penilaian.** Yang dinilai adalah **enam FR di atas**. Materi Part 1–8 adalah bahan kuliah
untuk memahami kearsipan; materi itu **bukan daftar fitur wajib**. Klaim sebelumnya bahwa "Part 5–8
harus diimplementasikan" **tidak ditemukan** dalam dokumen tugas.

---

## 2. Ringkasan Verdict

| FR | Status | Inti temuan | Tindakan minimal |
| :--- | :--- | :--- | :--- |
| FR-01 | **Terpenuhi** | Data peserta, pendaftaran, kehadiran, dan nilai tersimpan per angkatan; pencarian tersedia | Tidak ada kode baru; siapkan bukti |
| FR-02 | **Terpenuhi** | Nomor unik + gambar tanda tangan pada PDF; verifikasi lewat nomor/QR/hash. Keputusan D-01: **tanpa TTE** | Tidak ada kode baru; siapkan bukti |
| FR-03 | **Terpenuhi** | `/verify`, `/verify/s/{token}`, `/api/verify` | Tidak ada kode baru; siapkan bukti |
| FR-04 | **Terpenuhi** | Retensi kini mencakup `mengundurkan_diri` dan `dibatalkan`; `tidak_lulus` diperlakukan biasa | Selesai 2026-12-14 + 4 test |
| FR-05 | **Terpenuhi** | Rekap per program/periode + ekspor XLSX/PDF | Tidak ada kode baru; siapkan bukti |
| FR-06 | **Terpenuhi** | Permohonan reissue, keputusan, penerbitan pengganti, dan seluruh transisi diaudit | Tidak ada kode baru; siapkan bukti |

**Angka:** **6 FR terpenuhi**, 0 perlu perbaikan, 0 perlu klarifikasi. Perubahan kode hanya pada
FR-04 (satu command + empat test). FR-02 tidak memerlukan kode karena keputusan memilih tanda
tangan gambar.

---

## 3. Audit per Kebutuhan Fungsional

### FR-01 — Data peserta per angkatan

**Teks tugas.** Sistem menyimpan data peserta (pendaftaran, kehadiran, nilai) per angkatan/kelas
agar mudah ditelusuri.

| Bukti | Lokasi |
| :--- | :--- |
| Tabel peserta | `participants` |
| Tabel pendaftaran per angkatan | `enrollments` (`participant_id`, `batch_id`, `status_pendaftaran`) |
| Tabel kehadiran | `attendance` (`enrollment_id`, `training_session_id`, `status`) |
| Nilai | `enrollments.nilai_akhir` + `enrollments.status_kelulusan` |
| Nilai per komponen (tidak dipakai UI) | `assessments`, `grades` |
| Halaman | `/admin/batches/{batch}`, `/admin/participants` |
| Pencarian | `TrainingController@participants` — filter NIK, nama, tahun, angkatan |
| Bukti uji | `tests/Feature/TrainingManagementTest.php` — 4 test |

**Status: Terpenuhi.** Catatan: nilai disimpan sebagai **nilai akhir**, bukan rincian per komponen.
Tugas hanya menyebut "nilai" tanpa meminta komponen, sehingga ini tidak dianggap gap. Jika dosen
meminta nilai per komponen, itu keputusan baru (lihat §9).

---

### FR-02 — Nomor unik dan tanda tangan digital

**Teks tugas.** Sistem menerbitkan sertifikat dengan nomor unik dan tanda tangan digital yang bisa
diverifikasi.

| Unsur | Kondisi | Bukti |
| :--- | :--- | :--- |
| Nomor unik | **Ada** | `CertificateNumberGenerator`, unique index `certificates.nomor_sertifikat` |
| Sertifikat PDF | **Ada** | `CertificatePdfRenderer` |
| Tanda tangan pada PDF | **Ada, berupa gambar** | `certificate_templates.tanda_tangan_path`, `CertificateSignature` |
| Tanda tangan kriptografis (TTE) | **Tidak ada** | Tidak ada integrasi BSrE/PSrE, tidak ada sertifikat penandatangan |
| Verifikasi keaslian dokumen | **Ada** | Nomor unik, `qr_token`, `file_hash` SHA-256, halaman publik |
| Identitas penandatangan di halaman verifikasi | **Tidak ditampilkan** | `v_public_certificate` tidak memuat nama/jabatan penandatangan |
| Bukti uji | `CertificateIssuanceTest`, `CertificateQrAndSignatureTest`, `DatabaseConstraintTest` |

**Status: Terpenuhi (keputusan D-01 = A, 2026-12-14).** Dua tafsir yang sempat muncul:

- **Tafsir A (fungsional).** "Tanda tangan digital" berarti tanda tangan penandatangan yang
  tercantum pada dokumen digital, dan keaslian sertifikat diverifikasi lewat nomor unik/QR.
  Dengan tafsir ini, FR-02 **terpenuhi** karena PDF memuat gambar tanda tangan dan halaman publik
  memverifikasi nomor.
- **Tafsir B (kriptografis).** "Tanda tangan digital" berarti tanda tangan elektronik tersertifikasi
  yang dapat divalidasi secara kriptografis (TTE). Dengan tafsir ini, FR-02 **belum terpenuhi**:
  gambar tanda tangan tidak membuktikan identitas penandatangan, dan `file_hash` hanya membuktikan
  keutuhan berkas, bukan identitas penanda tangan.

**Tindakan minimal yang tidak keluar lingkup.** Bila dosen memakai Tafsir A, tidak perlu kode.
Bila menginginkan bukti yang lebih kuat tanpa TTE, tambahkan **nama dan jabatan penandatangan**
pada hasil verifikasi publik (mengambil dari template). Ini masih dalam FR-02 dan tidak menambah
tabel. Bila dosen menuntut Tafsir B, itu **pekerjaan baru di luar lingkup saat ini** dan harus
disetujui lebih dulu.

**Keputusan pemilik tugas (2026-12-14).** Tanda tangan cukup berupa **gambar tanda tangan yang
ditempel pada sertifikat** — Tafsir A. Tidak ada TTE, tidak ada integrasi BSrE/PSrE, dan tidak ada
kode tambahan. FR-02 dinyatakan terpenuhi.

---

### FR-03 — Halaman publik verifikasi

**Teks tugas.** Sistem menyediakan halaman publik untuk mengecek keaslian sertifikat memakai nomor
uniknya.

| Bukti | Lokasi |
| :--- | :--- |
| Halaman form & hasil | `/verify` (`CertificateVerificationController`) |
| Verifikasi via QR | `/verify/s/{token}` |
| API publik | `/api/verify` |
| Sumber data aman | view `v_public_certificate` (tanpa NIK, alamat, email, telepon) |
| Log percobaan | `verification_logs` |
| Rate limit | 60/menit (GET), 20/menit (POST/API) |
| Bukti uji | `CertificateVerificationTest`, `CertificateVerificationApiTest` — 10 test |

**Status: Terpenuhi.** Tidak ada gap.

---

### FR-04 — Aturan masa simpan

**Teks tugas.** Sistem menerapkan aturan masa simpan untuk data peserta yang **sudah lulus/tidak
aktif**.

| Bukti | Lokasi |
| :--- | :--- |
| Tabel kebijakan | `retention_policies` (`retention_years`, `basis`, `action`, `is_active`) |
| Scheduler | `retention:archive-alumni` setiap 02.00 (`routes/console.php`) |
| Eksekusi | `App\Console\Commands\ArchiveAlumni` |
| Aksi | `arsipkan` → `archived_at`; `cold_storage` → `archived_at` + `storage_tier=cold`; `hapus_lembut` → `deleted_at` |
| Pemulihan | `RetentionPolicyController@restoreParticipant` |
| Bukti uji | `AlumniRetentionTest` — 6 test |

**Gap yang ditemukan.** `ArchiveAlumni::eligibleAlumni()` mensyaratkan **seluruh** enrollment
berstatus `status_pendaftaran = 'selesai'` **dan** `status_kelulusan = 'lulus'`. Akibatnya:

- Peserta `mengundurkan_diri` **tidak pernah** diarsipkan.
- Peserta `dibatalkan` **tidak pernah** diarsipkan.
- Peserta `selesai` tetapi `tidak_lulus` **tidak pernah** diarsipkan.

Padahal FR-04 menyebut "sudah lulus/**tidak aktif**". Jadi "tidak aktif" belum tercakup.

**Status: Terpenuhi (diperbaiki 2026-12-14).** `ArchiveAlumni::eligibleAlumni()` kini menerima
dua jenis enrollment terminal:

1. `status_pendaftaran = 'selesai'` **dan** `status_kelulusan = 'lulus'` (perilaku lama), atau
2. `status_pendaftaran` = `mengundurkan_diri` atau `dibatalkan` (perilaku baru).

Syarat tambahan: `batches.tanggal_selesai < cutoff`, dan peserta **tidak** memiliki enrollment
`terdaftar`/`aktif`. Peserta dengan `status_kelulusan = 'tidak_lulus'` **tidak** menjadi sasaran
retensi (diperlakukan biasa), sesuai keputusan D-02 = A.

Bukti: `tests/Feature/AlumniRetentionTest.php` — 4 test baru (`withdrew`, `cancelled`,
`failed treated as usual`, `active enrollment`) dan seluruh test lama tetap lulus.

---

### FR-05 — Laporan rekap kelulusan

**Teks tugas.** Sistem membuat laporan rekap kelulusan per program/periode secara otomatis.

| Bukti | Lokasi |
| :--- | :--- |
| Halaman rekap | `/admin/reports/graduation` |
| Agregasi | `GraduationReportController@reportRows` — group by program + tahun |
| Filter | rentang `tanggal_selesai` |
| Ekspor | XLSX (`GraduationReportExport`) dan PDF |
| Audit | aksi `EXPORT` |
| Bukti uji | `GraduationReportTest` — 4 test |

**Status: Terpenuhi.** Catatan: laporan dibuat saat diminta (on-demand), bukan terjadwal. Kata
"otomatis" pada tugas berarti tidak disusun manual; ini terpenuhi. Jika dosen menuntut ekspor
terjadwal, itu keputusan baru.

---

### FR-06 — Jejak audit penerbitan ulang

**Teks tugas.** Sistem mencatat setiap kali sertifikat diterbitkan ulang (bila ada permintaan
duplikat yang sah).

| Bukti | Lokasi |
| :--- | :--- |
| Tabel permohonan | `certificate_reissues` |
| Pengajuan | `CertificateReissueService@create` — hanya sertifikat `aktif`, satu permohonan terbuka |
| Keputusan | `approve`/`reject` — penyetuju ≠ pengaju |
| Penerbitan pengganti | `complete` — lama `diganti`, baru `aktif`, relasi `replaced_by_id` |
| Audit | `CREATE_REISSUE`, `APPROVE_REISSUE`, `REJECT_REISSUE`, `REISSUE`, `REPLACE_CERTIFICATE` |
| Pencegahan duplikat | partial unique index `ux_certificates_active_enrollment` |
| Bukti uji | `CertificateReissueTest` — 11 test; `DatabaseConstraintTest` — 2 test |

**Status: Terpenuhi.** Tidak ada gap.

---

## 4. Register Pekerjaan di Luar Lingkup Tugas

Seluruh isi `docs/rencana-implementasi-materi.md` (9 tahap, 59 tugas) **tidak boleh** dijadikan
pekerjaan tugas. Dokumen itu tetap disimpan sebagai backlog pengembangan, tetapi statusnya diubah
menjadi *Superseded untuk lingkup tugas*.

| Tahap | Isi | Status terhadap tugas | Alasan |
| :---: | :--- | :--- | :--- |
| 1 | Klasifikasi 3 level + JRA | **Di luar lingkup** | Tidak ada FR yang meminta klasifikasi/JRA |
| 2 | Deklarasi `ACTIVE_RECORD` + `is_locked` | **Di luar lingkup** | FR-02 hanya meminta nomor unik + tanda tangan; tidak meminta state machine |
| 3 | Level akses SKKAAD + secure viewer + watermark | **Di luar lingkup** | FR-03 hanya meminta halaman publik; RBAC 2 peran sudah cukup |
| 4 | Dashboard AP/AK + early warning | **Di luar lingkup** | Tidak ada FR tentang AP/AK |
| 5 | `record_versions` + check-in/out | **Di luar lingkup** | Tidak ada FR tentang version control |
| 6 | `virtual_folders` + `record_loans` | **Di luar lingkup** | Tidak ada FR tentang penyimpanan fisik/peminjaman |
| 7 | Penyusutan + berita acara + DPA | **Di luar lingkup** | FR-04 hanya meminta aturan masa simpan, bukan BA/DPA |
| 8 | Backup 3-2-1 + 2FA + PDP | **Di luar lingkup** | Tidak ada FR; ini operasional, bukan kebutuhan tugas |
| 9 | OCR + full-text | **Di luar lingkup** | Tidak ada FR; FR-01 hanya "mudah ditelusuri" |
| — | Fitur `F5-*`, `F6-*`, `F7-*`, `F8-*` di `analisis-materi-5-8.md` | **Referensi teori** | Boleh dibahas di BAB II, tidak dikerjakan untuk tugas |

**Aturan penjaga.** Sebelum menambah tabel/route/fitur baru, tanyakan: "FR mana yang menuntut ini?"
Jika tidak ada jawaban FR-01..FR-06, pekerjaan itu **tidak dikerjakan** untuk tugas ini.

---

## 5. Temuan Audit

| ID | Temuan | Tingkat | Bukti | Status |
| :--- | :--- | :--- | :--- | :--- |
| AUD-01 | Klaim "materi Part 5–8 wajib diimplementasikan" tidak ada dalam dokumen tugas | Tinggi (scope) | PDF tugas hanya memuat FR-01..FR-06 | Dikoreksi di dokumen ini |
| AUD-02 | Rencana 9 tahap (59 tugas) jauh melebihi 6 FR | Tinggi (scope) | `rencana-implementasi-materi.md` | Ditandai *Superseded* |
| AUD-03 | FR-04 belum mencakup peserta "tidak aktif" | Sedang (fungsional) | `ArchiveAlumni::eligibleAlumni()` | **Ditutup 2026-12-14** — eligibility diperluas + 4 test |
| AUD-04 | FR-02: tanda tangan masih gambar; verifikasi publik tidak menampilkan penandatangan | Sedang (tafsir) | `CertificateSignature`, `v_public_certificate` | **Ditutup 2026-12-14** — D-01 memilih Tafsir A (gambar) |
| AUD-05 | Nilai per komponen (`assessments`/`grades`) tidak dipakai UI | Rendah | `TrainingController@updateScore` | Bukan gap; tugas tidak meminta komponen |
| AUD-06 | Laporan rekap memakai status batch `selesai` dan `tanggal_selesai` terisi | Rendah | `GraduationReportController` | Sesuai; angkatan belum selesai tidak dihitung |
| AUD-07 | Retensi default 5 tahun disisipkan lewat migrasi, bukan seeder | Rendah | migrasi `2026_10_27_000018` | Tidak memengaruhi FR-04, tetapi catat sebagai technical debt |

---

## 6. Rencana Minimal (Hanya untuk FR-01..FR-06)

Rincian lengkap ada di [`rencana-implementasi-tugas.md`](rencana-implementasi-tugas.md).

| Tahap | Isi | Pemilik | Bobot | Status |
| :---: | :--- | :---: | :---: | :--- |
| A | Kumpulkan bukti FR-01, FR-03, FR-05, FR-06 (test + tangkapan layar + skrip demo) | Salman | 3 | Berjalan |
| B | Perbaiki FR-04: arsipkan peserta `mengundurkan_diri`/`dibatalkan` + test | Hans | 3 | **Selesai 2026-12-14** |
| C | Putuskan FR-02; keputusan D-01 = A (gambar), tanpa kode | Hans | 2 | **Selesai 2026-12-14** |
| D | UAT per FR + rangkum bukti untuk laporan | Salman | 3 | Berjalan |

**Total 11 poin**, jauh di bawah 164 poin rencana sebelumnya. Ini yang sesuai tugas.

---

## 7. Traceability FR Tugas → KF PRD → Bukti

| FR tugas | KF pada PRD | Berkas utama | Test |
| :--- | :--- | :--- | :--- |
| FR-01 | KF-PES-01, KF-PES-02, KF-ABS-01, KF-NIL-01 | `TrainingController`, `participants`, `enrollments`, `attendance` | `TrainingManagementTest` |
| FR-02 | KF-SERT-01, KF-SERT-03, KF-SERT-04, KF-SERT-05 | `CertificateIssuer`, `CertificateNumberGenerator`, `CertificateSignature` | `CertificateIssuanceTest`, `CertificateQrAndSignatureTest` |
| FR-03 | KF-VRF-01, KF-VRF-02, KF-VRF-03, KF-VRF-04 | `CertificateVerificationController`, API, `v_public_certificate` | `CertificateVerificationTest`, `CertificateVerificationApiTest` |
| FR-04 | KF-RET-01, KF-RET-02, KF-RET-03 | `RetentionPolicyController`, `ArchiveAlumni` | `AlumniRetentionTest` |
| FR-05 | KF-RPT-01, KF-RPT-02 | `GraduationReportController`, `GraduationReportExport` | `GraduationReportTest` |
| FR-06 | KF-RIL-01, KF-RIL-02, KF-RIL-03, KF-AUD-01 | `CertificateReissueService`, `certificate_reissues` | `CertificateReissueTest` |

---

## 8. Bukti Verifikasi

| Pemeriksaan | Hasil |
| :--- | :--- |
| `php artisan test` | 96 test, 409 assertion, 0 gagal |
| `composer lint:check` | 122 file, 0 gagal |
| `npm run build` | sukses |
| `composer audit --locked` | 0 advisory |
| Migrasi + seed di DB scratch | 23 migrasi, 2 seeder, sukses |
| HTTP `/verify?nomor=PEL/2026/0001` | 200, menampilkan nama/program/angkatan, tanpa NIK/email |
| HTTP `/api/verify` | 200, JSON kolom aman |
| HTTP `/dashboard` tanpa sesi | 302 ke login |
| RBAC staf | 403 di `/admin/users` dan `/admin/retention` |

Semua bukti di atas dijalankan pada 2026-12-14. Audit awal tidak mengubah kode; setelah keputusan
D-01/D-02, hanya FR-04 yang diperbaiki (lihat §6).

---

## 9. Keputusan

| # | Pertanyaan | Jawaban | Tanggal |
| :---: | :--- | :--- | :--- |
| D-01 | Apakah "tanda tangan digital" pada FR-02 berarti gambar tanda tangan pada dokumen digital atau TTE kriptografis? | **A — gambar tanda tangan ditempel pada sertifikat**, tanpa TTE | 2026-12-14 |
| D-02 | Apakah "tidak aktif" pada FR-04 mencakup peserta tidak lulus? | **A — hanya `mengundurkan_diri` dan `dibatalkan`**; `tidak_lulus` diperlakukan biasa | 2026-12-14 |
| D-03 | Apakah laporan FR-05 harus terjadwal otomatis, atau cukup dibuat saat diminta? | A — on-demand (default; tidak ada permintaan terjadwal) | Belum dijawab eksplisit |
| D-04 | Apakah nilai pada FR-01 harus per komponen? | A — nilai akhir (default) | Belum dijawab eksplisit |

---

## 10. Kesimpulan

1. Aplikasi **memenuhi 6 dari 6 FR**.
2. **FR-04** sudah diperbaiki: peserta `mengundurkan_diri` dan `dibatalkan` ikut terkena retensi;
   `tidak_lulus` tidak diproses. Bukti: 4 test baru di `AlumniRetentionTest`.
3. **FR-02** dinyatakan terpenuhi dengan Tafsir A: gambar tanda tangan pada sertifikat + verifikasi
   nomor/QR/hash. Tidak ada TTE dan tidak ada kode tambahan.
4. Rencana 9 tahap **tidak boleh dijalankan** untuk tugas ini. Dokumen itu dipertahankan hanya
   sebagai backlog pengembangan dan sudah ditandai *Superseded*.
5. Sisa pekerjaan hanya **bukti UAT** untuk FR-01, FR-03, FR-05, FR-06 (Tahap A dan D).
