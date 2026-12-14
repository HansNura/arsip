# Dokumentasi Spesifikasi e-ARSIP

e-ARSIP adalah sistem arsip **sertifikat pelatihan** untuk lembaga pelatihan: mengelola program,
angkatan, peserta, absensi, nilai, penerbitan sertifikat bernomor unik, verifikasi publik atas
keaslian sertifikat, penerbitan ulang dengan pemisahan tugas, retensi alumni, dan jejak audit yang
tidak dapat diubah. Dokumen di folder ini adalah spesifikasi yang menjadi acuan pengembangan;
kode pada `app/`, `database/`, dan `resources/` adalah implementasinya.

## Ringkasan Kemampuan

- **Katalog pelatihan** — program, angkatan, pertemuan, dan komponen penilaian; arsip lembut dengan
  penjagaan referensial.
- **Peserta** — pendaftaran berbasis NIK tanpa duplikasi per angkatan, kuota, pencarian multi-filter
  (NIK, nama, tahun, angkatan), dan pemulihan peserta terhapus.
- **Absensi & kelulusan** — absensi per pertemuan; nilai akhir 0–100 dibandingkan dengan ambang
  program untuk menentukan `lulus`/`tidak lulus`.
- **Sertifikasi** — nomor atomik `{prefix}/{tahun}/{urut:04d}`, PDF A4 landscape di disk privat,
  hash SHA-256, QR bertoken acak, penerbitan tunggal dan massal, unduhan terautentikasi.
- **Verifikasi publik** — tiga jalur (nomor, token QR, API JSON), hanya kolom aman, dibatasi laju,
  setiap percobaan tercatat.
- **Penerbitan ulang** — pengajuan oleh staf, keputusan oleh admin dengan aturan penyetuju ≠
  pengaju, penerbitan pengganti dalam satu transaksi.
- **Pelaporan** — rekap kelulusan per program/periode, ekspor XLSX dan PDF yang diaudit.
- **Retensi** — kebijakan tunggal yang aktif, eksekusi harian 02.00, aksi arsip/cold storage/hapus
  lembut, dan pemulihan.
- **Audit** — `audit_logs` append-only yang ditegakkan trigger database.

## Indeks Dokumen

| Dokumen | Format / Lokasi | Deskripsi Singkat |
| :--- | :--- | :--- |
| **Product Requirements Document (v1.3)** | [`PRD_e-ARSIP.md`](PRD_e-ARSIP.md) | 34 KF, 19 US, OKR, RBAC, NFR, 15 keputusan terbuka, roadmap, pemetaan FR tugas |
| **Use Case Diagram (v1.0)** | [`USE_CASE_DIAGRAM.md`](USE_CASE_DIAGRAM.md) | 3 batas aktor, 19 UC, aturan `include`/`extend` |
| **Use Case Specifications (v1.0)** | [`USE_CASE_SPECIFICATIONS.md`](USE_CASE_SPECIFICATIONS.md) | Pre/post-condition, jalur dasar, jalur penolakan dan validasi |
| **Activity Diagrams (v1.0)** | [`ACTIVITY_DIAGRAMS.md`](ACTIVITY_DIAGRAMS.md) | 19 swimlane alur, termasuk langkah penguncian dan audit |
| **Database Design & ERD (v1.0)** | [`DATABASE_DESIGN_ERD.md`](DATABASE_DESIGN_ERD.md) | Konvensi, CDM, PDM, kamus 17 tabel, DDL SQLite, trigger |
| **Deployment Guide (v1.0)** | [`DEPLOYMENT_GUIDE.md`](DEPLOYMENT_GUIDE.md) | Topologi, env, inisialisasi, health check, backup/restore |
| **Traceability Audit Keamanan (v1.0)** | [`TRACEABILITY_security-audit.md`](TRACEABILITY_security-audit.md) | 17 temuan, status per temuan, bukti verifikasi 2026-12-14 |

> README ini adalah indeks dan tidak menghitung dirinya sendiri. Tujuh dokumen di atas adalah
> seluruh isi suite. Dokumen lama di `docs/` (`erd.md`, `uat.md`, `laporan-adpl.md`,
> `tutor-salman.md`) tetap berlaku sebagai riwayat dan lampiran akademik, tetapi **bukan** acuan
> tunggal bila berbeda dengan suite ini.

## Aktor dan Hak Akses

Mekanisme: session Laravel + middleware `role` (`EnsureUserHasRole`) + `EnsureUserIsActive`.
Tidak ada policy/gate maupun paket permission.

| Aktor | Peran pada `users.role` | Tanggung Jawab |
| :--- | :--- | :--- |
| Publik | — (tanpa akun) | Verifikasi sertifikat, tanpa akses data lain |
| Staf Arsip | `staf_arsip` | Operasional: program, angkatan, peserta, absensi, nilai, sertifikat, reissue, laporan |
| Admin | `admin` | Semua tugas staf + pengguna, retensi, persetujuan reissue, template |

Matriks rinci dan aturan penegakan ada di [`PRD_e-ARSIP.md` §3.2](PRD_e-ARSIP.md#32-matriks-hak-akses-definitif).

## Tumpukan Teknologi yang Disepakati

- **Bahasa/Framework:** PHP 8.2+, Laravel 12.
- **Database:** SQLite 3.35+ (default; mendukung partial index, view, trigger). PostgreSQL menjadi
  opsi bila keputusan PRD §7.8-13 mengalihkan; MySQL **tidak** didukung oleh `UPDATE ... RETURNING`.
- **Tampilan:** Blade + Tailwind CSS 4 + Vite 7; vanilla JS tanpa SPA framework.
- **PDF:** `barryvdh/laravel-dompdf`. **QR:** `endroid/qr-code`. **Excel:** `maatwebsite/excel`.
- **Penyimpanan:** disk `local` (`storage/app/private`), bukan `public`.
- **Pengujian:** PHPUnit 11 (91 metode uji, 20 file). **Linter:** Laravel Pint. **CI:** GitHub Actions.

## Roadmap

Detail ada di [`PRD_e-ARSIP.md` §8](PRD_e-ARSIP.md#8-jadwal-rilis--pembagian-sprint).

- **Sprint 0** — keputusan §7.8-1/-2/-3/-13, spike penerbitan 30 sertifikat, uji restore.
- **Sprint 1** — tutup celah otorisasi (template, kata sandi, maker-checker), audit CRUD.
- **Sprint 2** — produksi: TLS, cron, backup + restore drill, WAL/busy timeout.
- **Sprint 3** — integritas data lanjutan, import data lama / pembatalan bila masuk MVP.
- **Fase 2** — antrean penerbitan, notifikasi, FTS5, tanda tangan kriptografis, multi-lembaga.

## Status Dokumen

Suite ini berstatus **Conditionally Approved**: perilaku yang sudah ada terdokumentasi dan dapat
dieksekusi, tetapi **15 keputusan bisnis** pada
[`PRD_e-ARSIP.md` §7.8](PRD_e-ARSIP.md#78-keputusan-bisnis-terbuka) masih terbuka.

Audit keamanan 2026-12-14 (`TRACEABILITY_security-audit.md`): **92 test / 400 assertion lulus**,
Pint bersih, build aset sukses, `composer audit` bersih. Empat temuan tingkat tinggi ditangani:
audit mutasi operasional, verifikasi hash PDF, pemotongan `X-Request-Id`, dan patch dependensi.
Dua temuan tinggi masih menunggu keputusan: otorisasi template sertifikat (§7.8-6) dan mitigasi
pengambilalihan akun (§7.8-7).

Yang paling memblokir:

1. Baseline angka pain point (§7.8-1).
2. Infrastruktur produksi dan backup (§7.8-2).
3. Masa retensi yang sah (§7.8-3).
4. Pemisahan tugas reissue vs kemampuan admin mereset kata sandi staf (§7.8-7).
5. Mesin database produksi: SQLite atau PostgreSQL (§7.8-13).

Selama kelima hal itu belum diputuskan, dokumen **tidak** boleh disebut *Approved for Execution*.

## Kepemilikan

Proyek akademik tim e-ARSIP: Helgi Nur Allamsyah dan Salman Alfaridzi. Lisensi mengikuti
repositori induk.
