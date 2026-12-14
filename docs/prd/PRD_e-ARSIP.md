# Product Requirements Document (PRD)
## e-ARSIP — Sistem Arsip Sertifikat Pelatihan

| Metadata Proyek | Keterangan |
| :--- | :--- |
| **Nama Proyek** | e-ARSIP |
| **Versi Dokumen** | 1.3 |
| **Status** | **Conditionally Approved** — siap dieksekusi setelah 15 keputusan pada §7.8 dijawab |
| **Target Pengguna** | Publik (tanpa akun), Staf Arsip (`staf_arsip`), Admin (`admin`) |
| **Penyusun** | Tim e-ARSIP (Helgi Nur Allamsyah, Salman Alfaridzi) |
| **Tanggal Efektif** | 2026-12-14 |
| **Dokumen Induk** | Dokumen ini. Seluruh dokumen pendamping berada di `docs/prd/` |
| **Basis Sumber** | Kode pada branch `main` commit `b2a1a20`, `docs/erd.md`, `README.md`, `docs/uat.md` |
| **Changelog v1.3** | 2026-12-14: keputusan tugas — FR-02 memakai gambar tanda tangan (tanpa TTE); FR-04 mencakup `mengundurkan_diri`/`dibatalkan` dan **tidak** memproses `tidak_lulus`. KF-RET-02 diperjelas; Lampiran C diperbarui; 4 test retensi ditambahkan. |
| **Changelog v1.2** | 2026-12-14: penyelarasan lingkup tugas — dokumen tugas hanya menilai FR-01..FR-06. Rencana klasifikasi/JRA, kunci arsip, level akses, pinjam, berita acara, backup, dan OCR dinyatakan **di luar lingkup tugas**. Ditambahkan §1.4-1 dan Lampiran C (pemetaan FR → KF). |
| **Changelog v1.1** | 2026-12-14: hasil audit keamanan — audit mutasi program/angkatan/pendaftaran/absensi/nilai ditambahkan (KF-AUD-01), hash PDF diverifikasi saat unduh (KF-SERT-04), `X-Request-Id` dipotong 64 karakter, 41 paket dependensi diperbarui dan seluruh advisory ditutup. Detail: [`TRACEABILITY_security-audit.md`](TRACEABILITY_security-audit.md) |
| **Changelog v1.0** | Terbit awal: menetapkan 34 kebutuhan fungsional (KF), 19 user story (US), 19 use case (UC), 15 keputusan terbuka, kamus data 17 tabel domain, serta memisahkan dokumen pendamping agar PRD tidak menduplikasi skema dan diagram |

**Cara membaca status ini.** Seluruh perilaku yang sudah ada di kode didokumentasikan sebagai
*as-built*. Aturan bisnis yang hanya pemilik produk yang boleh menetapkan (angka baseline,
masa retensi, bobot nilai, kebijakan kata sandi, target deployment) dicatat di §7.8 dan **tidak
ditebak**. Karena §7.8 masih terbuka, status dokumen adalah **Conditionally Approved**, bukan
*Approved for Execution*.

---

## 📑 Daftar Isi

- [1. Ringkasan Eksekutif & Penyelarasan Bisnis](#1-ringkasan-eksekutif--penyelarasan-bisnis)
- [2. Metrik Keberhasilan & Rencana Analitik](#2-metrik-keberhasilan--rencana-analitik)
- [3. Profil Pengguna & Matriks Hak Akses (RBAC)](#3-profil-pengguna--matriks-hak-akses-rbac)
- [4. Analisis Kebutuhan Fungsional](#4-analisis-kebutuhan-fungsional-perangkat-lunak)
- [5. Arsitektur Alur Bisnis & Rekayasa Sistem](#5-arsitektur-alur-bisnis--rekayasa-sistem)
- [6. Standar Desain Antarmuka Global](#6-standar-desain-antarmuka-global)
- [7. Analisis Kebutuhan Non-Fungsional](#7-analisis-kebutuhan-non-fungsional)
- [8. Jadwal Rilis & Pembagian Sprint](#8-jadwal-rilis--pembagian-sprint)
- [Lampiran A. Kepatuhan Implementasi v1.0](#lampiran-a-kepatuhan-implementasi-v10)
- [Lampiran B. Inventaris Route](#lampiran-b-inventaris-route)
- [Lampiran C. Pemetaan FR Tugas → KF PRD](#lampiran-c-pemetaan-fr-tugas--kf-prd)

**Dokumen pendamping**

| Dokumen | Isi |
| :--- | :--- |
| [`USE_CASE_DIAGRAM.md`](USE_CASE_DIAGRAM.md) | Batas aktor dan use case per aktor |
| [`USE_CASE_SPECIFICATIONS.md`](USE_CASE_SPECIFICATIONS.md) | Pre/post-condition, jalur dasar, jalur alternatif |
| [`ACTIVITY_DIAGRAMS.md`](ACTIVITY_DIAGRAMS.md) | Swimlane alur per use case |
| [`DATABASE_DESIGN_ERD.md`](DATABASE_DESIGN_ERD.md) | CDM → PDM → kamus data → DDL SQLite |
| [`DEPLOYMENT_GUIDE.md`](DEPLOYMENT_GUIDE.md) | Topologi, env, inisialisasi, backup/restore |

---

## 1. Ringkasan Eksekutif & Penyelarasan Bisnis

### 1.1 Latar Belakang & Data Titik Masalah (*Pain Points*)

> **Peringatan angka.** Seluruh angka pada §1.1 adalah **asumsi awal** yang belum diukur pada
> lembaga sasaran. Angka ini wajib diganti dengan hasil wawancara sebelum dokumen berstatus
> *Approved* (lihat §7.8-1). PRD yang memuat baseline palsu menghasilkan OKR palsu dan kriteria
> penerimaan yang tidak dapat diuji.

1. **Penerbitan sertifikat manual dan berulang.** Nomor sertifikat dan isi PDF disusun per peserta
   di pengolah kata dan spreadsheet; satu angkatan 30 peserta memerlukan ±3–5 hari kerja
   (asumsi). Konsekuensi: penerbitan tertunda dan peserta menunggu.
2. **Nomor sertifikat berisiko ganda.** Penomoran manual tanpa sumber tunggal membuat dua petugas
   dapat memakai nomor yang sama; rekonsiliasi hanya ditemukan saat ada pengaduan (asumsi).
   Konsekuensi: sertifikat harus dicetak ulang dan kredibilitas lembaga turun.
3. **Verifikasi keaslian bergantung pada manusia.** Pihak ketiga harus menghubungi panitia dan
   menunggu 1–3 hari kerja untuk konfirmasi (asumsi). Konsekuensi: verifikasi tidak dapat
   dilakukan di luar jam kerja dan hasilnya tidak tercatat.
4. **Arsip tersebar di folder dan lemari.** Satu berkas lama dicari >15 menit karena tidak ada
   indeks tunggal per peserta/angkatan (asumsi). Konsekuensi: laporan kelulusan disusun ulang
   setiap kali diminta.
5. **Retensi data tidak terkontrol.** Data alumni bertahun-tahun bercampur dengan data angkatan
   aktif sehingga biaya penyimpanan dan risiko data pribadi meningkat (asumsi).
6. **Penerbitan ulang tanpa jejak persetujuan.** Penggantian sertifikat dilakukan lewat pesan
   pribadi; tidak ada catatan siapa mengajukan dan siapa menyetujui (asumsi). Konsekuensi: sulit
   diaudit ketika terjadi sengketa.

### 1.2 Tujuan Sistem

- Menjadi **satu sumber kebenaran** data peserta, angkatan, nilai, dan sertifikat pelatihan.
- Menerbitkan sertifikat bernomor unik secara **atomik** dan menyimpan PDF di penyimpanan privat.
- Menyediakan **verifikasi publik** atas keaslian sertifikat tanpa membocorkan data pribadi.
- Menjaga **jejak audit** yang tidak dapat diubah untuk aksi administratif dan keputusan.
- Mengelola **retensi** alumni secara terjadwal dan dapat dipulihkan.
- Memisahkan tugas **pengaju** dan **penyetuju** pada penerbitan ulang.

### 1.3 Penyelarasan Sasaran Bisnis (*OKR*)

| Sasaran Strategis Bisnis | Inisiatif Fitur Sistem | Target Kuantitatif (3 Bulan Pasca Go-Live) |
| :--- | :--- | :--- |
| Penerbitan sertifikat selesai pada hari nilai ditetapkan | KF-SERT-01, KF-SERT-02, KF-SERT-03, KF-SERT-04 | Waktu siklus dari nilai final ke PDF tersedia ≤1 jam per angkatan 30 peserta (baseline asumsi 3–5 hari) |
| Tidak ada nomor sertifikat ganda | KF-SERT-03 + unique index `nomor_sertifikat` | 0 duplikasi nomor per 1.000 sertifikat terbit |
| Verifikasi keaslian mandiri 24/7 | KF-VRF-01, KF-VRF-02, KF-VRF-03 | ≥90% permintaan verifikasi selesai tanpa menghubungi panitia |
| Rekap kelulusan dapat diterbitkan tanpa menyusun ulang | KF-RPT-01, KF-RPT-02 | Waktu penyusunan rekap ≤5 menit (baseline asumsi 4–8 jam) |
| Setiap keputusan penerbitan ulang dapat ditelusuri | KF-RIL-01, KF-RIL-02, KF-RIL-03, KF-AUD-01 | 100% permohonan memiliki pengaju, penyetuju, dan cap waktu |
| Data pribadi alumni tidak disimpan melampaui kebijakan | KF-RET-01, KF-RET-02, KF-RET-03 | 100% alumni melewati masa retensi masuk `cold_storage` atau soft delete |

### 1.4 Batasan Ruang Lingkup (Scope Boundaries)

**In-Scope (Fase 1 / MVP)**

- Autentikasi sesi, RBAC `admin` dan `staf_arsip`, manajemen pengguna, perubahan kata sandi.
- Program pelatihan, angkatan, pertemuan, pendaftaran peserta, absensi, nilai akhir.
- Penerbitan sertifikat per peserta dan massal per angkatan; nomor unik; PDF privat; QR token.
- Verifikasi publik (nomor, token QR, API JSON) beserta pembatasan laju dan log.
- Penerbitan ulang dengan pemisahan tugas pengaju/penyetuju.
- Rekap kelulusan dan ekspor XLSX/PDF.
- Kebijakan retensi, eksekusi terjadwal, dan pemulihan alumni.

**Out-of-Scope (Fase 1 — Ditangguhkan)**

- Tanda tangan kriptografis/PKI pada PDF. Fase 1 memakai gambar tanda tangan + hash SHA-256
  (dinyatakan pada `README.md` dan dipertahankan di sini).
- Import data lama (ARSIP-007). Tabel `data_imports` sudah ada tetapi belum ada route, controller,
  atau job. *Dipindahkan ke Fase 2.*
- Pembatalan sertifikat melalui antarmuka. Kolom `dibatalkan_at` dan `alasan_pembatalan` serta
  status `dibatalkan` sudah ada dan sudah dibaca halaman verifikasi, tetapi belum ada route/UI.
  *Dipindahkan ke Fase 2.*
- Notifikasi email/WhatsApp. `MAIL_MAILER=log`; tidak ada Notification/Job.
- Multi-lembaga (multi-tenant), portal peserta, aplikasi mobile native.
- Penilaian per komponen melalui UI (`assessments`/`grades` tidak dipakai UI; lihat §4.2-5).
- Tanda tangan digital per penandatangan, versi template via unggah desain, dan penyuntingan
  tata letak PDF dari aplikasi.
- Antrean pekerjaan asinkron (`QUEUE_CONNECTION=database` belum dipakai; penerbitan massal sinkron).

**Lingkup tugas akademik (FR-01..FR-06).** Dokumen ini mendokumentasikan aplikasi secara
keseluruhan. Untuk penilaian tugas Manajemen Kearsipan, **hanya enam kebutuhan fungsional** pada
dokumen tugas yang dinilai: penyimpanan data peserta, nomor unik + tanda tangan, verifikasi publik,
retensi, rekap kelulusan, dan audit penerbitan ulang. Fitur di luar enam FR tersebut — termasuk
klasifikasi/JRA, kunci arsip, level akses, peminjaman, berita acara, backup, dan OCR — **tidak boleh
ditambahkan untuk tugas**. Pemetaan lengkap: [`Lampiran C`](#lampiran-c-pemetaan-fr-tugas--kf-prd)
dan [`audit-kesesuaian-tugas.md`](../audit-kesesuaian-tugas.md).

---

## 2. Metrik Keberhasilan & Rencana Analitik

### 2.1 Kerangka Metrik Keberhasilan

```text
[North Star Metric]
Waktu siklus penerbitan sertifikat (nilai final ditetapkan → PDF dapat diunduh)
Baseline: 3–5 hari kerja per angkatan (asumsi §1.1-1)
Target MVP: ≤1 hari kerja
Target 3 bulan: ≤1 jam per angkatan 30 peserta
```

#### A. Primary Metrics (Lagging)

1. **Share sertifikat terbit melalui sistem** — `sertifikat diterbitkan sistem / total sertifikat
   angkatan`. Target: 100% pada angkatan yang dimulai setelah go-live.
2. **Median waktu siklus penerbitan** — selisih `certificates.tanggal_terbit` dengan waktu
   `enrollments.status_kelulusan` berubah menjadi `lulus`. Target: ≤1 jam (angkatan 30 peserta).
   Catatan: timestamp perubahan kelulusan belum disimpan; lihat §7.8-11.
3. **Tingkat duplikasi nomor** — `1 - (nomor unik / total terbit)`. Target: 0.

#### B. Leading Indicators

1. **Cakupan data lengkap per angkatan** — `angkatan dengan absensi tiap pertemuan ≥1 dan nilai
   akhir terisi / total angkatan berjalan`. Target: ≥95% sebelum tanggal selesai.
2. **Permintaan verifikasi publik per minggu** — dihitung dari `verification_logs`. Target: ≥20
   per minggu setelah sosialisasi.
3. **Rasio reissue selesai ≤2 hari kerja** — dari `created_at` ke `completed_at`. Target: ≥90%.

#### C. Guardrail Metrics

1. **Kegagalan penerbitan** — `certificates gagal / percobaan terbit`. Batas: <2%. Jika dilampaui:
   batch dihentikan dan error per enrollment ditampilkan (§5.2-5).
2. **Latensi verifikasi publik P95** — batas 500 ms pada 10 permintaan/detik. Jika dilampaui:
   permintaan dibatasi `throttle` (bukan menambah worker tanpa pengukuran).
3. **Kegagalan penulisan audit** — batas 0. Kegagalan menulis `audit_logs` harus menggagalkan
   transaksi yang diaudit, bukan diabaikan.
4. **Berkas PDF hilang** — `certificates.file_path` tanpa berkas di disk. Batas 0; unduhan
   mengembalikan 404 (perilaku saat ini) dan harus dilaporkan sebagai insiden data.

> **Catatan metode.** Metrik 1–3 saat ini **belum diinstrumentasikan**. `audit_logs` dan
> `verification_logs` menyediakan bahan mentah, tetapi tidak ada query/report khusus metrik.
> Kolom "status" pada tabel implementasi (Lampiran A) menandai metrik yang belum dapat dihitung.

### 2.2 Skema Pelacakan Event

Event di bawah ini adalah **nama aksi nyata** pada `audit_logs.action` dan `verification_logs`,
bukan rencana event baru. Menambah event berarti menambah pemanggilan `AuditLogger::record()`.

| Nama Event | Pemicu (*Trigger*) | Properti Payload |
| :--- | :--- | :--- |
| `LOGIN` | Login berhasil | `email` |
| `LOGOUT` | Logout oleh pengguna | `email` |
| `PASSWORD_CHANGE` | Perubahan kata sandi sendiri | `email` |
| `CREATE_USER` / `UPDATE_USER` / `ACTIVATE_USER` / `DEACTIVATE_USER` | Mutasi akun oleh admin | `nama`, `email`, `role`, `is_active` |
| `ISSUE_CERTIFICATE` | Sertifikat tunggal berhasil | `nomor_sertifikat`, `enrollment_id`, `file_path` |
| `UPDATE_CERTIFICATE_TEMPLATE` | Perubahan nama/jabatan/gambar tanda tangan | `tanda_tangan_path`, `nama_penandatangan`, `jabatan_penandatangan` |
| `CREATE_REISSUE` | Permohonan reissue dibuat | `original_certificate_id`, `nomor_sertifikat`, `alasan` |
| `APPROVE_REISSUE` / `REJECT_REISSUE` | Keputusan admin | `status`, `disetujui_oleh`, `catatan_keputusan`, `decided_at` |
| `REISSUE` | Sertifikat pengganti terbit | `status`, `new_certificate_id`, `completed_at` |
| `REPLACE_CERTIFICATE` | Sertifikat lama diganti | `status`, `replaced_by_id`, `new_nomor_sertifikat` |
| `EXPORT` | Ekspor rekap XLSX/PDF | `report`, `format`, `filters`, `rows` |
| `CREATE_RETENTION_POLICY` / `UPDATE_RETENTION_POLICY` | Perubahan kebijakan retensi | `nama`, `entity_type`, `basis`, `retention_years`, `action`, `is_active` |
| `RETENTION_ARCHIVE` | Eksekusi terjadwal | `action`, `retention_years`, `cutoff`, `processed` |
| `RESTORE_PARTICIPANT` | Pemulihan alumni | `archived_at`, `storage_tier` |
| *(tanpa nama aksi; tabel `verification_logs`)* | Setiap verifikasi publik | `nomor_sertifikat_input`, `certificate_id`, `hasil`, `ip_address`, `user_agent` |

---

## 3. Profil Pengguna & Matriks Hak Akses (RBAC)

### 3.1 Profil Pengguna Mendalam

#### 1. Publik — Pengguna Tanpa Akun

- **Profil Demografis:** Pemberi kerja, panitia lain, atau pemilik sertifikat; membuka dari ponsel
  atau desktop; koneksi tidak selalu stabil.
- **Tanggung Jawab:** Memeriksa keaslian sertifikat berdasarkan nomor yang tercetak atau QR pada
  PDF/lembar cetak.
- **Titik Frustrasi:** Harus menelepon panitia dan menunggu; tidak tahu apakah nomor yang diketik
  salah atau sertifikat memang tidak ada.
- **Implikasi UX/UI:** Satu kolom input nomor + tombol; hasil harus membedakan **valid**,
  **dibatalkan**, dan **tidak ditemukan** secara eksplisit; tidak menampilkan NIK, alamat, email,
  atau nomor telepon; halaman harus ringan karena CDN font eksternal.

#### 2. Staf Arsip — Peran `staf_arsip`

- **Profil Demografis:** Petugas administrasi pelatihan; bekerja di desktop kantor; terbiasa
  spreadsheet.
- **Tanggung Jawab:** Memelihara program dan angkatan, mendaftarkan peserta, mencatat absensi,
  mengisi nilai akhir, menerbitkan sertifikat, mengajukan/memproses penerbitan ulang, membuat
  laporan.
- **Titik Frustrasi:** Data peserta tersebar; lupa nomor sertifikat; harus mengetik ulang daftar
  peserta setiap angkatan.
- **Implikasi UX/UI:** Pencarian peserta multi-filter (NIK, nama, tahun, angkatan) pada satu
  halaman; aksi massal per angkatan; tabel dengan kolom aksi yang konsisten; pesan validasi bahasa
  Indonesia.

#### 3. Admin — Peran `admin`

- **Profil Demografis:** Penanggung jawab arsip/lembaga; akses tidak rutin.
- **Tanggung Jawab:** Semua tugas staf ditambah manajemen akun, kebijakan retensi, persetujuan
  penerbitan ulang, dan pengelolaan template/tanda tangan.
- **Titik Frustrasi:** Tidak dapat membuktikan siapa menyetujui apa; ragu apakah data lama masih
  tersimpan.
- **Implikasi UX/UI:** Halaman keputusan reissue harus menampilkan alasan pemohon, nomor sertifikat
  asal, dan kolom catatan keputusan dalam satu layar; menu administrasi hanya tampil untuk admin.

### 3.2 Matriks Hak Akses Definitif

> **Implementasi:** session Laravel + middleware `role` (`App\Http\Middleware\EnsureUserHasRole`)
> dan middleware global `EnsureUserIsActive`. Peran disimpan pada `users.role` (enum `admin`,
> `staf_arsip`). Tidak ada policy/gate maupun paket permission.
> **Pemetaan aktor:** `Publik` = tanpa akun (guest); `Staf Arsip` = `staf_arsip`;
> `Admin` = `admin`. Jumlah peran pada seeder = 2 (`UserSeeder`), aktor pada diagram = 3.
> Perbedaan ini disengaja dan didokumentasikan di `USE_CASE_DIAGRAM.md` §1.

| Modul & Hak Fungsional | Publik | Staf Arsip | Admin | Keterangan Aturan Kontrol |
| :--- | :---: | :---: | :---: | :--- |
| Verifikasi sertifikat (nomor/QR/API) | Read Only | Read Only | Read Only | Tanpa login; `throttle` 20–60/menit; hanya kolom aman |
| Landing page | Read Only | Read Only | Read Only | Route publik |
| Dashboard | No Access | Read Only | Read Only | `auth` |
| Profil & ubah kata sandi sendiri | No Access | Execute | Execute | `auth`; verifikasi kata sandi saat ini |
| Program pelatihan | No Access | CRUD | CRUD | `auth` saja; hapus = soft delete + guard |
| Angkatan & pertemuan | No Access | CRUD | CRUD | `auth` saja; hapus ditolak bila ada enrollment |
| Pendaftaran peserta | No Access | CRUD | CRUD | `auth` saja; NIK 16 digit; kuota |
| Pencarian peserta | No Access | Read Only | Read Only | `auth` saja |
| Absensi per pertemuan | No Access | Execute | Execute | `auth` saja |
| Input nilai akhir | No Access | Execute | Execute | `auth` saja; 0–100 |
| Terbitkan sertifikat (tunggal/massal) | No Access | Execute | Execute | `auth` + `role:admin,staf_arsip` |
| Unduh PDF sertifikat | No Access | Execute | Execute | `auth` + `role`; disk privat |
| Template & tanda tangan sertifikat | No Access | **CRUD*** | CRUD | `role:admin,staf_arsip` saat ini; *target spec: Admin saja (§7.8-6)* |
| Penerbitan ulang — ajukan & proses | No Access | Execute | Execute | `role:admin,staf_arsip` |
| Penerbitan ulang — setujui/tolak | No Access | No Access | **Approve / Reject** | `role:admin`; penyetuju ≠ pengaju |
| Laporan & ekspor | No Access | Read Only + Execute | Read Only + Execute | `role:admin,staf_arsip`; ekspor diaudit |
| Retensi (kebijakan & pemulihan) | No Access | No Access | CRUD | `role:admin` |
| Manajemen pengguna | No Access | No Access | CRUD | `role:admin`; dilarang menonaktifkan/menurunkan diri sendiri |

**Aturan tambahan penegakan**

1. **Akun nonaktif** — `EnsureUserIsActive` memaksa logout dan menghapus sesi pada request
   berikutnya, meskipun cookie masih valid.
2. **Pemisahan tugas reissue** — `CertificateReissueService::ensureDifferentApprover()` menolak
   bila `disetujui_oleh` sama dengan `diproses_oleh`.
3. **Perlindungan akun sendiri** — `AdminUserController` menolak perubahan `role` dan `is_active`
   untuk akun yang sedang dipakai.
4. **Celah yang harus ditutup (defect)** — admin dapat mengatur ulang kata sandi pengguna lain
   melalui `UpdateUserRequest` (`password` opsional). Secara teori admin dapat mengambil alih akun
   staf, membuat permohonan reissue, lalu menyetujuinya sendiri. Mitigasi wajib ditetapkan pada
   §7.8-7; sampai ditutup, pemisahan tugas belum terbukti kuat.
5. **Hak akses route ≠ hak akses menu** — menu admin disembunyikan di layout, tetapi otorisasi
   tetap ditentukan middleware route. Menyembunyikan menu bukan kontrol keamanan.
6. **Publik tidak dapat menulis** — seluruh route tulis berada di grup `auth`.

---

## 4. Analisis Kebutuhan Fungsional Perangkat Lunak

### 4.1 Katalog & Matriks Kebutuhan Fungsional

Kolom **Proses** memuat aturan validasi, komputasi, dan penguncian. Kolom **Prioritas** hanya
bernilai `Must Have` atau `Should Have`.

| Kode KF | Nama Kebutuhan Fungsional | Masalah Pekerjaan yang Diselesaikan | Apa yang Harus Dilakukan Perangkat Lunak | Masukan (Input) | Proses Sistem (Validasi & Komputasi) | Luaran (Output) | Prioritas |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :---: |
| **KF-AUTH-01** | Login & logout | Petugas butuh akses terbatas dan tercatat | Memverifikasi kredensial, membuat sesi, mencatat login/logout | Email, kata sandi, opsi *remember* | Email dinormalisasi lowercase; `Auth::attempt` + `is_active=true`; `throttle:5,1`; sesi diregenerasi; `LOGIN`/`LOGOUT` diaudit | Sesi aktif, `users.last_login_at` diperbarui | **Must Have** |
| **KF-AUTH-02** | Ubah kata sandi sendiri | Kata sandi harus dapat diganti tanpa admin | Memverifikasi kata sandi saat ini lalu menyimpan yang baru | Kata sandi saat ini, kata sandi baru + konfirmasi | `current_password` diverifikasi; panjang minimum dari satu kebijakan tunggal (§7.8-5); cast `hashed`; `PASSWORD_CHANGE` diaudit | Kata sandi baru tersimpan | **Must Have** |
| **KF-AUTH-03** | Penonaktifan akun seketika | Akun yang dinonaktifkan tidak boleh tetap memakai sesi | Memutus sesi pengguna nonaktif pada request berikutnya | — | Middleware web memeriksa `is_active`; logout + invalidate + regenerate token; redirect login dengan pesan | Sesi berakhir | **Must Have** |
| **KF-ADM-01** | Pengelolaan akun pengguna | Penambahan/penghentian petugas harus terkontrol | Menambah, mengubah, menonaktifkan akun; menetapkan peran | Nama, email, kata sandi, peran, status aktif | Email unik case-insensitive (partial unique index); peran ∈ enum; kata sandi dikonfirmasi; setiap mutasi diaudit | Akun tersimpan/nonaktif | **Must Have** |
| **KF-ADM-02** | Perlindungan akun sendiri | Admin dapat mengunci dirinya atau menurunkan haknya | Menolak perubahan peran/status untuk akun sendiri dan menolak reset tanpa jejak | Perubahan akun | Tolak `role ≠ admin` untuk diri sendiri; tolak `is_active=false` untuk diri sendiri; reset kata sandi pengguna lain wajib diaudit (§7.8-7) | Perubahan ditolak dengan pesan | **Must Have** |
| **KF-PRG-01** | Pengelolaan program pelatihan | Program berulang perlu katalog tetap | CRUD program + arsip lembut | Kode program, nama, deskripsi, standar kompetensi, durasi jam, nilai minimum lulus, status aktif | `kode_program` unik; `nilai_min_lulus` 0–100; soft delete; hapus ditolak bila masih punya angkatan | Program aktif/terarsip | **Must Have** |
| **KF-BTC-01** | Pengelolaan angkatan | Angkatan menghubungkan program dengan peserta | CRUD angkatan + arsip lembut | Program, kode angkatan, nama, tahun, tanggal mulai/selesai, kuota, lokasi, status | `kode_batch` unik; tahun 2000–2100; `tanggal_selesai ≥ tanggal_mulai`; hapus ditolak bila punya enrollment (termasuk trashed) | Angkatan tersimpan | **Must Have** |
| **KF-BTC-02** | Pengelolaan pertemuan | Absensi butuh satuan pertemuan | Menambah pertemuan per angkatan | Nomor pertemuan, tanggal, topik | `(batch_id, pertemuan_ke)` unik; nomor ≥1 | Daftar pertemuan | **Must Have** |
| **KF-PES-01** | Pendaftaran peserta | Peserta harus terhubung ke angkatan tanpa duplikasi | Mendaftarkan peserta ke angkatan, membuat/memulihkan data peserta berdasarkan NIK | NIK, nama, email, telepon, tanggal daftar, status pendaftaran | NIK 16 digit; peserta dicari via `withTrashed`; tolak bila sudah terdaftar di angkatan; tolak bila kuota penuh; transaksi; restore peserta soft-deleted | Enrollment baru | **Must Have** |
| **KF-PES-02** | Pencarian peserta | Mencari data lama harus cepat | Mencari enrollment berdasarkan NIK, nama, tahun, dan angkatan | Kata kunci dan filter | `LIKE '%q%'` pada NIK/nama; filter tahun/angkatan; paginasi 20; wildcard belum di-escape (§7.8-12) | Daftar peserta | **Must Have** |
| **KF-ABS-01** | Pencatatan absensi | Kehadiran harus tercatat per pertemuan | Menyimpan status absensi massal per pertemuan | Status per enrollment (`hadir`/`izin`/`sakit`/`alpa`) | Hanya enrollment milik angkatan; nilai kosong menghapus baris; `updateOrCreate`; `dicatat_oleh` diisi; transaksi | Matriks absensi | **Must Have** |
| **KF-NIL-01** | Nilai akhir & kelulusan | Kelulusan harus konsisten dengan ambang program | Menyimpan nilai akhir dan menghitung status kelulusan | Nilai akhir 0–100 atau kosong | `belum_dinilai` bila kosong; `lulus` bila `nilai ≥ programs.nilai_min_lulus`; selain itu `tidak_lulus`; nilai 0–100 | Status kelulusan diperbarui | **Must Have** |
| **KF-SERT-01** | Penerbitan sertifikat per peserta | Satu sertifikat sah per peserta per kelulusan | Menerbitkan PDF, nomor, token QR, hash, dan baris `certificates` | Enrollment yang lulus | Tolak bila tidak lulus; tolak bila sudah ada sertifikat `aktif`; render PDF; simpan ke disk privat; transaksi; bersihkan berkas bila gagal | Sertifikat `aktif` + PDF | **Must Have** |
| **KF-SERT-02** | Penerbitan massal per angkatan | Menerbitkan 30–100 sertifikat satu per satu tidak efisien | Menerbitkan untuk semua enrollment lulus tanpa sertifikat aktif | Angkatan | Per enrollment: transaksi sendiri; hitung `issued`/`skipped`/`failed`; kegagalan satu peserta tidak membatalkan lainnya; error dikumpulkan | Ringkasan hasil + sertifikat | **Must Have** |
| **KF-SERT-03** | Nomor sertifikat unik | Nomor ganda merusak kredibilitas | Mengalokasikan nomor atomik per program/tahun | Program, tahun, prefix (opsional) | Prefix `[A-Z0-9-]{1,20}` uppercase; `INSERT OR IGNORE` + `UPDATE ... RETURNING`; format `{prefix}/{tahun}/{urut:04d}`; retry maksimal `certificate.max_attempts` (default 3) | Nomor unik | **Must Have** |
| **KF-SERT-04** | PDF privat & hash integritas | Sertifikat tidak boleh diakses publik langsung | Merender PDF A4 landscape dan menyimpannya di disk privat | Data peserta, program, nomor, QR, tanda tangan | Nama berkas disanitasi; path `certificates/{tahun}/{nomor}.pdf`; `file_hash = sha256(pdf)`; unduhan hanya lewat route terautentikasi | Berkas PDF privat | **Must Have** |
| **KF-SERT-05** | QR verifikasi bertoken | QR pada sertifikat tidak boleh memuat nomor yang bisa ditebak | Membuat token acak dan URL verifikasi | Nomor sertifikat | `qr_token` 48 karakter acak, unik; URL `/verify/s/{token}`; QR PNG 320 px, koreksi Medium; token dicari di `certificates` | Gambar QR pada PDF | **Must Have** |
| **KF-SERT-06** | Unduhan sertifikat | Petugas perlu mengirim ulang PDF | Mengunduh PDF dengan nama berkas aman | ID sertifikat | Cek berkas ada di disk, jika tidak 404; nama unduhan `sertifikat-{nomor}.pdf`; `Content-Type: application/pdf` | Berkas unduhan | **Must Have** |
| **KF-SERT-07** | Template & tanda tangan | Sertifikat harus memuat penandatangan yang benar | Mengubah nama, jabatan, dan gambar tanda tangan pada template aktif | Nama, jabatan, berkas gambar, opsi hapus | Gambar `png/jpg/jpeg`, maks 1 MB; berkas lama dihapus saat diganti; audit sebelum/sesudah; **otorisasi target: admin saja** (§7.8-6) | Template diperbarui | **Must Have** |
| **KF-VRF-01** | Verifikasi berbasis nomor | Publik harus dapat memeriksa tanpa akun | Menampilkan hasil verifikasi dari input nomor | Nomor sertifikat | Baca `v_public_certificate`; hasil `valid`/`dibatalkan`/`tidak_ditemukan`; catat log; `throttle` 60/menit (GET) dan 20/menit (POST) | Halaman hasil | **Must Have** |
| **KF-VRF-02** | Verifikasi berbasis token QR | Pemindai QR harus langsung mendapat hasil | Menampilkan hasil berdasarkan token | Token 16–64 alfanumerik | Cari `certificates.qr_token`; baca view; catat log; `throttle` 60/menit | Halaman hasil | **Must Have** |
| **KF-VRF-03** | API verifikasi JSON | Integrasi eksternal butuh hasil terstruktur | Mengembalikan JSON `{hasil, sertifikat}` | `nomor` | Validasi wajib, maks 120; hanya kolom aman; `throttle` 20/menit | JSON | **Must Have** |
| **KF-VRF-04** | Pembatasan laju & log verifikasi | Verifikasi publik adalah permukaan serangan | Membatasi permintaan dan mencatat setiap percobaan | IP, user agent, input | Input dipotong 120 karakter; UA dipotong 1000; simpan `hasil`, `certificate_id`; retensi log belum ditetapkan (§7.8-8) | Baris `verification_logs` | **Must Have** |
| **KF-RIL-01** | Pengajuan penerbitan ulang | Penggantian sertifikat harus tercatat | Membuat permohonan untuk sertifikat aktif | Nomor sertifikat, alasan, nama/kontak pemohon | Hanya status `aktif`; tolak bila ada permohonan `diajukan`/`disetujui` lain; `diproses_oleh` = pembuat; audit | Permohonan `diajukan` | **Must Have** |
| **KF-RIL-02** | Persetujuan dengan pemisahan tugas | Keputusan harus independen dari pengaju | Menyetujui/menolak dengan catatan | ID reissue, catatan keputusan | Hanya status `diajukan`; penyetuju ≠ pengaju; tolak wajib catatan; status `disetujui`/`ditolak`; `decided_at`; audit | Keputusan tercatat | **Must Have** |
| **KF-RIL-03** | Penerbitan sertifikat pengganti | Sertifikat pengganti harus sah dan menggantikan yang lama | Menerbitkan sertifikat baru dan menonaktifkan yang lama | Reissue `disetujui` | Urutan: set lama `diganti` → terbitkan baru `aktif` → isi `replaced_by_id` dan `new_certificate_id`; status `selesai`; transaksi; bersihkan PDF baru bila rollback | Sertifikat pengganti | **Must Have** |
| **KF-RPT-01** | Rekap kelulusan | Manajemen butuh angka per program/periode | Mengagregasi enrollment pada angkatan selesai | Filter tanggal selesai | Hanya `batches.status='selesai'`, `tanggal_selesai` terisi, batch/peserta tidak terhapus; kelompok program+tahun; hitung total/lulus/tidak lulus/belum dinilai | Tabel rekap | **Must Have** |
| **KF-RPT-02** | Ekspor rekap | Rekap harus dibagikan ke pihak luar | Mengekspor XLSX dan PDF | Filter yang sama | XLSX 6 kolom; PDF A4 landscape; `EXPORT` diaudit beserta filter dan jumlah baris | Berkas unduhan | **Must Have** |
| **KF-RET-01** | Kebijakan retensi | Retensi harus disepakati, bukan default tersembunyi | Mengelola kebijakan retensi peserta | Nama, masa (1–100 tahun), aksi, status aktif | Hanya satu kebijakan aktif per `entity_type`; `entity_type` dan `basis` dikunci `participants`/`tanggal_selesai_batch`; audit | Kebijakan aktif | **Must Have** |
| **KF-RET-02** | Eksekusi pengarsipan terjadwal | Retensi harus berjalan tanpa diingat | Menjalankan kebijakan harian | Kebijakan aktif | Pilih peserta dengan minimal satu enrollment `selesai+lulus` **atau** `mengundurkan_diri`/`dibatalkan`, `batches.tanggal_selesai < cutoff`, dan tanpa enrollment `terdaftar`/`aktif`; `tidak_lulus` tidak diproses; aksi `arsipkan`/`cold_storage`/`hapus_lembut`; chunk 200; audit per kebijakan | `archived_at`/`storage_tier`/`deleted_at` | **Must Have** |
| **KF-RET-03** | Pemulihan alumni | Kesalahan retensi harus dapat dibatalkan | Mengembalikan peserta terarsip | ID peserta | `restore()` + `archived_at=null` + `storage_tier=hot`; audit | Peserta aktif kembali | **Must Have** |
| **KF-DASH-01** | Ringkasan operasional | Petugas butuh gambaran cepat | Menampilkan 4 statistik dan tautan modul | — | Hitung peserta, angkatan, sertifikat `aktif`, reissue `diajukan` | Dashboard | **Must Have** |
| **KF-AUD-01** | Jejak audit append-only | Sengketa butuh bukti yang tidak dapat diubah | Mencatat aktor, aksi, entitas, data sebelum/sesudah, IP, UA, request ID | Aksi dan payload | `audit_logs` tanpa `updated_at`; trigger menolak UPDATE/DELETE; actor dari sesi atau parameter | Baris audit permanen | **Must Have** |
| **KF-AUD-02** | Pencatatan hasil verifikasi publik | Setiap pemeriksaan harus dapat ditelusuri | Mencatat input, hasil, IP, UA | Input verifikasi | Lihat KF-VRF-04 | Baris `verification_logs` | **Must Have** |

> **Prioritas.** Tidak ada item `Should Have` pada katalog ini karena seluruh kemampuan di atas sudah
> berjalan pada commit `b2a1a20`. Kemampuan yang ditangguhkan (import data lama, pembatalan
> sertifikat, notifikasi, penilaian per komponen) berada di §1.4 Out-of-Scope dan TIDAK boleh
> dimasukkan ke sprint MVP pada §8. Jika pemilik produk ingin memasukkannya ke MVP, statusnya naik
> menjadi `Must Have` dan §7.8-9/§7.8-10 harus dijawab lebih dulu.

### 4.2 Analisis Penyelesaian Masalah Pekerjaan Riil

#### 1. Nomor sertifikat ganda (terselesaikan oleh KF-SERT-03, KF-SERT-01)

- **Kondisi Pekerjaan Lama:** Petugas membuka daftar terakhir di spreadsheet, menyalin nomor
  terakhir, menambah satu, lalu mengetik manual. Dua petugas pada hari yang sama dapat memakai
  nomor yang sama.
- **Cara Kerja Sistem Menyelesaikan Masalah:**
  1. Sistem meminta nomor ke `certificate_number_sequences` untuk pasangan program+tahun.
  2. Baris urutan dibuat bila belum ada (`INSERT OR IGNORE`), lalu dinaikkan dan dibaca kembali
     dalam satu pernyataan `UPDATE ... RETURNING`.
  3. Nomor dibentuk dari `prefix/tahun/urut`; `prefix` divalidasi `[A-Z0-9-]{1,20}`.
  4. Unique index `certificates.nomor_sertifikat` menjadi jaring terakhir; pelanggaran unik
     dicoba ulang maksimal 3 kali.

#### 2. Verifikasi keaslian di luar jam kerja (terselesaikan oleh KF-VRF-01/02/03)

- **Kondisi Pekerjaan Lama:** Pihak ketiga mengirim pesan ke panitia, menunggu balasan, dan tidak
  ada catatan permintaan.
- **Cara Kerja Sistem Menyelesaikan Masalah:**
  1. Publik mengetik nomor pada `/verify` atau memindai QR pada PDF.
  2. Sistem membaca **hanya** view `v_public_certificate` (nama, program, kode angkatan, tahun,
     tanggal terbit, status).
  3. Hasil diklasifikasikan menjadi `valid`, `dibatalkan`, atau `tidak_ditemukan`.
  4. Setiap percobaan dicatat di `verification_logs` beserta IP dan hasilnya.

#### 3. Sertifikat hilang atau rusak (terselesaikan oleh KF-RIL-01/02/03)

- **Kondisi Pekerjaan Lama:** Penggantian dilakukan lewat percakapan pribadi; sertifikat lama
  tetap berlaku sehingga dua dokumen dapat beredar.
- **Cara Kerja Sistem Menyelesaikan Masalah:**
  1. Staf membuat permohonan dengan alasan wajib; sistem menolak bila sertifikat tidak aktif atau
     sudah ada permohonan terbuka.
  2. Admin memutuskan; sistem menolak bila penyetuju adalah pengaju.
  3. Staf memproses; dalam satu transaksi sertifikat lama menjadi `diganti` **sebelum** sertifikat
     baru dibuat, agar partial unique index "satu sertifikat aktif per enrollment" tidak dilanggar.
  4. Kedua sertifikat terhubung lewat `replaced_by_id` dan `new_certificate_id`; semua transisi
     masuk `audit_logs`.

#### 4. Angkatan selesai tetapi sertifikat belum terbit (terselesaikan oleh KF-SERT-02)

- **Kondisi Pekerjaan Lama:** Petugas harus membuka data satu per satu dan lupa sebagian.
- **Cara Kerja Sistem Menyelesaikan Masalah:**
  1. Petugas memilih angkatan dan menekan "Terbitkan semua".
  2. Sistem memilih enrollment `lulus` yang belum punya sertifikat `aktif`.
  3. Setiap enrollment diterbitkan dalam transaksi sendiri; kegagalan dicatat per ID.
  4. Ringkasan menampilkan jumlah terbit, dilewati, dan gagal, sehingga sisa pekerjaan terlihat.

#### 5. Nilai per komponen tidak dipakai (batasan yang dinyatakan, bukan diselesaikan)

- **Kondisi Pekerjaan Lama:** Nilai dihitung manual di spreadsheet dari beberapa komponen.
- **Cara Kerja Sistem Saat Ini:** Tabel `assessments` dan `grades` ada dan diisi data demo, tetapi
  **tidak ada UI** untuk mengisi nilai per komponen; `enrollments.nilai_akhir` diisi langsung dan
  `status_kelulusan` dihitung dari ambang program. Ini **berbeda** dari `docs/erd.md` §7.4 yang
  menyatakan `nilai_akhir = Σ(nilai × bobot/100)`.
- **Konsekuensi:** Bobot penilaian tidak mengikat. Keputusan apakah UI nilai per komponen dibangun
  atau tabel `assessments`/`grades` dibuang berada di §7.8-4. Sampai diputuskan, PRD menyatakan
  `nilai_akhir` sebagai **nilai otoritatif yang diinput**, dan laporan membaca kolom itu.

#### 6. Retensi tidak terkontrol (terselesaikan oleh KF-RET-01/02/03)

- **Kondisi Pekerjaan Lama:** Data alumni lama tetap di database utama tanpa penanda.
- **Cara Kerja Sistem Menyelesaikan Masalah:**
  1. Admin menetapkan kebijakan (masa 5 tahun, `cold_storage`) — satu kebijakan aktif.
  2. Scheduler 02:00 menjalankan `retention:archive-alumni`.
  3. Peserta yang memiliki enrollment `selesai+lulus` **atau** `mengundurkan_diri`/`dibatalkan`,
     dengan tanggal selesai angkatan lebih lama dari cutoff, diarsipkan. Peserta dengan enrollment
     `terdaftar`/`aktif` dilewati. Peserta `tidak_lulus` diperlakukan biasa (tidak diproses).
  4. Admin dapat memulihkan peserta; `archived_at` dikosongkan dan `storage_tier` kembali `hot`.

### 4.3 Spesifikasi Fungsional & Kriteria Penerimaan

#### US-AUTH-01: Masuk dan keluar ruang kerja (KF-AUTH-01, KF-AUTH-03)

- **User Story:** Sebagai petugas arsip, saya ingin masuk dengan akun saya dan keluar dengan aman,
  agar hanya orang berwenang yang dapat mengubah data.
- **Kriteria Penerimaan:**
  - Login berhasil mengarah ke `/dashboard`; email disimpan lowercase.
  - Akun `is_active=false` tidak dapat login dan sesi berjalan diputus pada request berikutnya.
  - Percobaan login dibatasi 5 per menit per IP.
  - Login dan logout tercatat di `audit_logs`.
  - **Skenario BDD:**
    ```gherkin
    Scenario: Akun dinonaktifkan saat sesi masih berjalan
      Given pengguna "staf@arsip.test" sudah login pada satu peramban
      And admin menetapkan "staf@arsip.test" menjadi nonaktif
      When pengguna membuka "/dashboard" pada peramban tersebut
      Then pengguna diarahkan ke "/login"
      And pesan "Akun Anda telah dinonaktifkan" tampil
      And sesi lama tidak dapat dipakai lagi
    ```

#### US-AUTH-02: Mengubah kata sandi sendiri (KF-AUTH-02)

- **User Story:** Sebagai pengguna, saya ingin mengganti kata sandi dengan memverifikasi kata sandi
  lama, agar akun tidak dapat diambil alih dari sesi yang terbuka.
- **Kriteria Penerimaan:**
  - Kata sandi lama salah → perubahan ditolak dengan pesan Indonesia.
  - Konfirmasi tidak cocok → ditolak.
  - Panjang minimum mengikuti satu kebijakan yang sama di semua jalur (§7.8-5).
  - Perubahan dicatat sebagai `PASSWORD_CHANGE`.
  - **Skenario BDD:**
    ```gherkin
    Scenario: Kata sandi lama salah
      Given pengguna login sebagai "staf@arsip.test"
      When pengguna mengirim kata sandi lama "salah-sekali" dan kata sandi baru yang valid
      Then respons menampilkan kesalahan pada "current_password"
      And kata sandi pengguna tidak berubah
      And tidak ada baris PASSWORD_CHANGE baru pada audit_logs
    ```

#### US-ADM-01: Mengelola akun petugas (KF-ADM-01, KF-ADM-02)

- **User Story:** Sebagai admin, saya ingin menambah, mengubah, dan menonaktifkan akun, agar akses
  mengikuti pergantian petugas.
- **Kriteria Penerimaan:**
  - Email unik tanpa membedakan kapital (`Admin@x` dan `admin@x` dianggap sama).
  - Peran hanya `admin` atau `staf_arsip`.
  - Admin tidak dapat menurunkan peran atau menonaktifkan akunnya sendiri.
  - Setiap mutasi menulis `CREATE_USER`/`UPDATE_USER`/`ACTIVATE_USER`/`DEACTIVATE_USER`.
  - **Skenario BDD:**
    ```gherkin
    Scenario: Admin mencoba menonaktifkan akun sendiri
      Given admin "admin@arsip.test" login
      When admin mengirim PATCH "/admin/users/{id-diri-sendiri}/toggle-active"
      Then respons menampilkan kesalahan "Anda tidak dapat menonaktifkan akun sendiri."
      And kolom is_active admin tetap 1
      And tidak ada aksi DEACTIVATE_USER pada audit_logs
    ```

#### US-PRG-01: Mengelola katalog program (KF-PRG-01)

- **User Story:** Sebagai staf arsip, saya ingin memelihara daftar program pelatihan, agar setiap
  angkatan terhubung ke program yang benar.
- **Kriteria Penerimaan:**
  - `kode_program` wajib dan unik; `nilai_min_lulus` 0–100.
  - Program dengan angkatan tidak dapat dihapus (soft delete) — pesan kesalahan ditampilkan.
  - Program tanpa angkatan dapat diarsipkan dan tidak muncul sebagai pilihan angkatan baru.
  - **Skenario BDD:**
    ```gherkin
    Scenario: Menghapus program yang masih memiliki angkatan
      Given program "PEL" memiliki 1 angkatan
      When staf menekan hapus pada program tersebut
      Then respons menampilkan kesalahan "Program tidak dapat diarsipkan selama masih memiliki angkatan."
      And kolom deleted_at program tetap NULL
      And angkatan tersebut masih dapat dibuka
    ```

#### US-BTC-01: Mengelola angkatan dan pertemuan (KF-BTC-01, KF-BTC-02)

- **User Story:** Sebagai staf arsip, saya ingin membuat angkatan dan pertemuannya, agar absensi
  dapat dicatat per pertemuan.
- **Kriteria Penerimaan:**
  - `kode_batch` unik; tahun 2000–2100; tanggal selesai tidak mendahului tanggal mulai.
  - Angkatan dengan enrollment tidak dapat dihapus, termasuk enrollment yang sudah soft-deleted.
  - Nomor pertemuan unik per angkatan; nomor ≥1.
  - **Skenario BDD:**
    ```gherkin
    Scenario: Tanggal selesai mendahului tanggal mulai
      Given staf membuka formulir angkatan baru
      When staf mengisi tanggal mulai "2026-03-10" dan tanggal selesai "2026-03-01"
      Then validasi menolak dengan pesan pada "tanggal_selesai"
      And tidak ada baris baru pada tabel batches
    ```

#### US-PES-01: Mendaftarkan peserta ke angkatan (KF-PES-01)

- **User Story:** Sebagai staf arsip, saya ingin mendaftarkan peserta dengan NIK, agar data peserta
  tidak terduplikasi ketika mengikuti beberapa angkatan.
- **Kriteria Penerimaan:**
  - NIK wajib 16 digit.
  - Peserta dengan NIK sama dan belum terdaftar pada angkatan itu memakai baris `participants`
    yang sudah ada.
  - Pendaftaran ganda pada angkatan yang sama ditolak.
  - Kuota penuh menolak pendaftaran baru.
  - Peserta yang soft-deleted dipulihkan saat didaftarkan kembali.
  - **Skenario BDD:**
    ```gherkin
    Scenario: Kuota angkatan sudah terpenuhi
      Given angkatan "2026-01" memiliki kuota 2 dan 2 enrollment
      When staf mendaftarkan NIK "3201010101010002"
      Then respons menampilkan kesalahan "Kuota angkatan sudah terpenuhi."
      And jumlah enrollment angkatan tetap 2
      And tidak ada participants baru dengan NIK tersebut
    ```

#### US-PES-02: Mencari peserta lintas angkatan (KF-PES-02)

- **User Story:** Sebagai staf arsip, saya ingin mencari peserta berdasarkan NIK, nama, tahun, dan
  angkatan, agar data lama dapat ditemukan tanpa membuka satu per satu.
- **Kriteria Penerimaan:**
  - Filter dapat dikombinasikan; hasil dipaginasi 20 per halaman dan mempertahankan query string.
  - NIK dan nama dicocokkan sebagian (`LIKE %q%`).
  - Hasil kosong menampilkan empty state, bukan tabel kosong tanpa penjelasan.

#### US-ABS-01: Mencatat absensi satu pertemuan (KF-ABS-01)

- **User Story:** Sebagai staf arsip, saya ingin mencatat kehadiran seluruh peserta pada satu
  pertemuan, agar kelulusan memiliki bukti kehadiran.
- **Kriteria Penerimaan:**
  - Hanya enrollment milik angkatan yang dapat diubah; ID asing menghasilkan 422.
  - Status kosong menghapus baris absensi (bukan menyimpan nilai kosong).
  - Perubahan dicatat dengan `dicatat_oleh`.
  - **Skenario BDD:**
    ```gherkin
    Scenario: Status absensi dikosongkan kembali
      Given enrollment 7 pada pertemuan 3 berstatus "hadir"
      When staf mengirim status kosong untuk enrollment 7
      Then baris attendance untuk enrollment 7 dan pertemuan 3 tidak ada
      And enrollment lain pada pertemuan tersebut tidak berubah
    ```

#### US-NIL-01: Menetapkan nilai akhir dan kelulusan (KF-NIL-01)

- **User Story:** Sebagai staf arsip, saya ingin memasukkan nilai akhir, agar status kelulusan
  dihitung otomatis dari ambang program.
- **Kriteria Penerimaan:**
  - Nilai 0–100 atau kosong; nilai di luar rentang ditolak.
  - Nilai kosong → `belum_dinilai`; `≥ nilai_min_lulus` → `lulus`; selain itu → `tidak_lulus`.
  - Perubahan nilai dicatat di audit (target; implementasi saat ini belum — Lampiran A).
  - **Skenario BDD:**
    ```gherkin
    Scenario: Nilai tepat pada ambang kelulusan
      Given program memiliki nilai_min_lulus 70
      When staf mengisi nilai_akhir 70 untuk enrollment 12
      Then status_kelulusan enrollment 12 menjadi "lulus"
      And nilai_akhir tersimpan 70.00
    ```

#### US-SERT-01: Menerbitkan satu sertifikat (KF-SERT-01, KF-SERT-03, KF-SERT-04, KF-SERT-05)

- **User Story:** Sebagai staf arsip, saya ingin menerbitkan sertifikat untuk peserta yang lulus,
  agar peserta menerima dokumen bernomor unik dan dapat diverifikasi.
- **Kriteria Penerimaan:**
  - Hanya enrollment `lulus`; selain itu ditolak dengan pesan.
  - Satu enrollment hanya boleh punya satu sertifikat `aktif`.
  - Nomor mengikuti format `{prefix}/{tahun}/{urut:04d}` dan unik.
  - PDF tersimpan di disk privat; `file_hash` terisi SHA-256.
  - QR memuat URL token, bukan nomor sertifikat.
  - **Skenario BDD:**
    ```gherkin
    Scenario: Mencoba menerbitkan dua sertifikat aktif untuk satu enrollment
      Given enrollment 5 sudah memiliki sertifikat aktif "PEL/2026/0001"
      When staf menerbitkan sertifikat lagi untuk enrollment 5
      Then respons menampilkan kesalahan "Peserta sudah memiliki sertifikat aktif."
      And jumlah sertifikat dengan enrollment_id 5 dan status "aktif" tetap 1
      And tidak ada berkas PDF baru di disk
    ```

#### US-SERT-02: Menerbitkan massal satu angkatan (KF-SERT-02)

- **User Story:** Sebagai staf arsip, saya ingin menerbitkan sertifikat seluruh angkatan sekaligus,
  agar penerbitan 30–100 peserta tidak dikerjakan satu per satu.
- **Kriteria Penerimaan:**
  - Hanya enrollment `lulus` tanpa sertifikat aktif yang diproses.
  - Ringkasan menampilkan jumlah terbit, dilewati, dan gagal.
  - Kegagalan satu enrollment tidak membatalkan yang lain; pesan error per enrollment ditampilkan.
  - **Skenario BDD:**
    ```gherkin
    Scenario: Sebagian peserta gagal diterbitkan
      Given angkatan memiliki 3 enrollment lulus, satu di antaranya sudah punya sertifikat aktif
      When staf menekan "Terbitkan semua"
      Then ringkasan menyatakan 2 diterbitkan dan 1 dilewati
      And 2 berkas PDF baru ada di disk
      And enrollment yang dilewati tidak berubah
    ```

#### US-SERT-03: Mengunduh sertifikat (KF-SERT-06)

- **User Story:** Sebagai staf arsip, saya ingin mengunduh PDF sertifikat lewat aplikasi, agar berkas
  tidak dapat diambil publik dari URL tebakan.
- **Kriteria Penerimaan:**
  - Hanya route terautentikasi + peran yang diizinkan.
  - Berkas tidak ada → 404 dengan pesan.
  - Nama unduhan disanitasi dari nomor sertifikat.
  - **Skenario BDD:**
    ```gherkin
    Scenario: Berkas PDF hilang dari disk
      Given baris certificate 9 memiliki file_path "certificates/2026/PEL-2026-0009.pdf"
      And berkas tersebut tidak ada di disk
      When staf membuka "/admin/certificates/9/download"
      Then respons 404 dengan pesan "Berkas sertifikat tidak ditemukan."
      And baris certificate 9 tidak diubah
    ```

#### US-SERT-04: Memperbarui template dan tanda tangan (KF-SERT-07)

- **User Story:** Sebagai admin, saya ingin mengubah nama, jabatan, dan gambar tanda tangan, agar
  sertifikat baru memakai penandatangan yang berlaku.
- **Kriteria Penerimaan:**
  - Berkas gambar `png/jpg/jpeg`, maksimum 1 MB; selain itu ditolak.
  - Mengganti gambar menghapus berkas lama.
  - Opsi hapus mengosongkan `tanda_tangan_path`.
  - Sebelum/sesudah perubahan dicatat di `audit_logs`.
  - Hanya admin yang boleh mengubah (target spec; lihat §7.8-6).
  - **Skenario BDD:**
    ```gherkin
    Scenario: Mengunggah berkas bukan gambar
      Given admin membuka halaman template sertifikat
      When admin mengunggah berkas "tanda-tangan.pdf"
      Then validasi menolak dengan pesan bahwa berkas harus berupa gambar png/jpg/jpeg
      And tanda_tangan_path pada template aktif tidak berubah
      And tidak ada baris UPDATE_CERTIFICATE_TEMPLATE baru
    ```

#### US-VRF-01: Memverifikasi sertifikat tanpa akun (KF-VRF-01, KF-VRF-02, KF-VRF-03, KF-VRF-04)

- **User Story:** Sebagai publik, saya ingin memeriksa sertifikat dengan nomor atau QR, agar saya
  dapat memastikan keasliannya tanpa menghubungi panitia.
- **Kriteria Penerimaan:**
  - Tiga jalur: form nomor, token QR, API JSON.
  - Hasil dibedakan `valid`, `dibatalkan`, `tidak_ditemukan`.
  - Tidak ada NIK, alamat, email, atau telepon yang tampil.
  - Setiap percobaan tercatat di `verification_logs` dengan IP.
  - API dibatasi 20 permintaan/menit; halaman 60/menit; submit 20/menit.
  - **Skenario BDD:**
    ```gherkin
    Scenario: Sertifikat yang sudah diganti tetap dapat diverifikasi
      Given sertifikat "PEL/2026/0001" berstatus "diganti"
      When publik membuka "/verify?nomor=PEL%2F2026%2F0001"
      Then halaman menampilkan hasil "dibatalkan"
      And nama peserta dan program tetap tampil
      And tidak ada NIK atau email pada respons HTML
      And satu baris verification_logs tercatat dengan certificate_id yang benar
    ```

#### US-RIL-01: Mengajukan, memutuskan, dan memproses penerbitan ulang (KF-RIL-01, KF-RIL-02, KF-RIL-03)

- **User Story:** Sebagai staf dan admin, saya ingin penggantian sertifikat tercatat dengan pengaju
  dan penyetuju berbeda, agar keputusan dapat dipertanggungjawabkan.
- **Kriteria Penerimaan:**
  - Permohonan hanya untuk sertifikat `aktif`; alasan wajib.
  - Tidak boleh ada dua permohonan terbuka untuk sertifikat yang sama.
  - Penyetuju harus berbeda dari pengaju; tolak wajib catatan.
  - Pemrosesan hanya untuk status `disetujui`; menghasilkan sertifikat baru dan menandai lama
    `diganti`.
  - Semua transisi diaudit.
  - **Skenario BDD:**
    ```gherkin
    Scenario: Pengaju mencoba menyetujui permohonannya sendiri
      Given staf "staf@arsip.test" membuat reissue 4 berstatus "diajukan"
      When akun yang sama mengirim POST "/admin/reissues/4/approve"
      Then respons menampilkan kesalahan "Penyetuju harus berbeda dari staf yang mengajukan permohonan."
      And status reissue 4 tetap "diajukan"
      And decided_at tetap NULL
    ```

#### US-RPT-01: Menyusun dan mengekspor rekap kelulusan (KF-RPT-01, KF-RPT-02)

- **User Story:** Sebagai staf arsip, saya ingin melihat dan mengekspor rekap kelulusan per program
  dan periode, agar laporan dapat diserahkan tanpa menyusun ulang spreadsheet.
- **Kriteria Penerimaan:**
  - Hanya angkatan berstatus `selesai` dengan tanggal selesai terisi.
  - Filter `from`/`to` saling mengikat dan tervalidasi.
  - XLSX berisi 6 kolom: Program, Periode, Total, Lulus, Tidak Lulus, Belum Dinilai.
  - PDF A4 landscape dengan isi sama.
  - Ekspor dicatat `EXPORT` beserta filter dan jumlah baris.
  - **Skenario BDD:**
    ```gherkin
    Scenario: Filter tanggal tidak lengkap
      Given staf membuka halaman rekap kelulusan
      When staf mengisi hanya tanggal "from" tanpa "to"
      Then validasi menolak dengan kesalahan pada "to"
      And tidak ada berkas ekspor yang dibuat
      And tidak ada baris EXPORT baru pada audit_logs
    ```

#### US-RET-01: Menjalankan dan membatalkan retensi (KF-RET-01, KF-RET-02, KF-RET-03)

- **User Story:** Sebagai admin, saya ingin menetapkan masa retensi dan memulihkan data yang salah
  diarsipkan, agar kepatuhan data pribadi terjaga tanpa kehilangan data permanen.
- **Kriteria Penerimaan:**
  - Hanya satu kebijakan `participants` aktif; mengaktifkan satu menonaktifkan yang lain.
  - Masa retensi 1–100 tahun.
  - Aksi `arsipkan` mengisi `archived_at`; `cold_storage` juga `storage_tier=cold`; `hapus_lembut`
    mengisi `deleted_at`.
  - Pemulihan mengosongkan `archived_at` dan mengembalikan `storage_tier=hot`.
  - Sertifikat dan audit log tidak dihapus permanen.
  - **Skenario BDD:**
    ```gherkin
    Scenario: Alumni dengan angkatan belum selesai tidak diarsipkan
      Given peserta A lulus pada angkatan yang selesai 6 tahun lalu
      And peserta A masih terdaftar pada angkatan yang belum selesai
      When perintah "retention:archive-alumni" dijalankan
      Then peserta A tidak memiliki archived_at
      And jumlah "processed" pada audit RETENTION_ARCHIVE tidak menghitung peserta A
    ```

#### US-DASH-01: Melihat ringkasan operasional (KF-DASH-01)

- **User Story:** Sebagai petugas, saya ingin melihat ringkasan pada satu layar, agar saya tahu
  pekerjaan yang menunggu.
- **Kriteria Penerimaan:**
  - Empat angka: peserta, angkatan, sertifikat aktif, reissue `diajukan`.
  - Angka dihitung saat halaman dibuka (tanpa cache).
  - Tautan cepat menuju modul terkait.

#### US-AUD-01: Menelusuri jejak audit (KF-AUD-01, KF-AUD-02)

- **User Story:** Sebagai admin, saya ingin setiap aksi penting tercatat dan tidak dapat diubah,
  agar saya dapat membuktikan siapa melakukan apa.
- **Kriteria Penerimaan:**
  - `audit_logs` menolak UPDATE dan DELETE pada level database (trigger).
  - Setiap baris memuat aktor (bila ada), aksi, tipe entitas, ID entitas, waktu, IP, UA.
  - Aksi yang **belum** diaudit dinyatakan pada Lampiran A sebagai celah, bukan diklaim lengkap.
  - **Skenario BDD:**
    ```gherkin
    Scenario: Mencoba mengubah baris audit
      Given tabel audit_logs memiliki 1 baris
      When perintah SQL "UPDATE audit_logs SET action = 'X'" dijalankan
      Then database membatalkan perintah dengan pesan "audit_logs bersifat append-only"
      And isi baris tersebut tidak berubah
    ```

---

## 5. Arsitektur Alur Bisnis & Rekayasa Sistem

### 5.1 Diagram Logika Penerbitan Sertifikat End-to-End

```mermaid
flowchart TD
    A[Staf memilih enrollment lulus] --> B{status_kelulusan = lulus?}
    B -->|Tidak| E1[ValidationException: hanya peserta lulus]
    B -->|Ya| C{Sudah ada sertifikat aktif?}
    C -->|Ya| E2[ValidationException: sudah punya sertifikat aktif]
    C -->|Tidak| D[Ambil template aktif]
    D --> F[Tahun = tahun berjalan]
    F --> G[Alokasi nomor: INSERT OR IGNORE + UPDATE RETURNING]
    G --> H[qr_token = 48 karakter acak]
    H --> I[Render PDF + QR + tanda tangan]
    I --> J[Simpan PDF ke disk privat]
    J --> K[BEGIN TRANSACTION]
    K --> L[INSERT certificates + file_hash]
    L --> M[Audit ISSUE_CERTIFICATE]
    M --> N[COMMIT]
    N --> O[Sertifikat aktif + PDF tersedia]
    K -->|Gagal| P[Rollback + hapus PDF]
    P --> E3[Kembalikan error 500]
```

### 5.2 Spesifikasi Penanganan Persaingan Data

#### 1. Alokasi nomor sertifikat (penguncian baris urutan)

- **Skenario Masalah:** Dua permintaan penerbitan untuk program dan tahun yang sama tiba bersamaan.
  Jika nomor dibaca lalu ditulis terpisah, keduanya dapat memperoleh nomor yang sama.
- **Implementasi Teknis:**
  ```sql
  BEGIN;
  INSERT OR IGNORE INTO certificate_number_sequences
      (program_id, tahun, prefix, last_number, created_at, updated_at)
      VALUES (:program_id, :tahun, :prefix, 0, :now, :now);

  UPDATE certificate_number_sequences
     SET last_number = last_number + 1, updated_at = :now
   WHERE program_id = :program_id AND tahun = :tahun
  RETURNING prefix, last_number;
  COMMIT;
  ```
- **Urutan penguncian:** hanya satu baris urutan yang dikunci per alokasi, sehingga tidak ada
  siklus kunci. Jaring pengaman kedua adalah unique index `certificates.nomor_sertifikat`; bila
  terjadi pelanggaran unik, alokasi diulang maksimal `certificate.max_attempts` (default 3).
- **Batasan:** SQLite hanya mengizinkan satu penulis. Transaksi di atas harus pendek; jangan
  merender PDF di dalam transaksi.

#### 2. Pencegahan sertifikat aktif ganda (idempotency)

- **Skenario Masalah:** Petugas menekan tombol terbit dua kali, atau dua petugas menerbitkan
  enrollment yang sama.
- **Tempat penyimpanan:** partial unique index pada tabel `certificates`:
  ```sql
  CREATE UNIQUE INDEX ux_certificates_active_enrollment
      ON certificates(enrollment_id)
      WHERE status = 'aktif';
  ```
- **Perilaku:** insert kedua gagal di level database meskipun pemeriksaan aplikasi terlewat.
  Pemeriksaan aplikasi (`exists()`) hanya untuk pesan yang ramah, bukan kontrol utama.

#### 3. Pencegahan pendaftaran ganda

- **Skenario Masalah:** Dua petugas mendaftarkan NIK yang sama ke angkatan yang sama.
- **Tempat penyimpanan:**
  ```sql
  CREATE UNIQUE INDEX ux_enrollments_participant_batch
      ON enrollments(participant_id, batch_id)
      WHERE deleted_at IS NULL;
  ```
- **Perilaku:** pemeriksaan aplikasi memberi pesan; index mencegah duplikasi bila balapan terjadi.

#### 4. Urutan transisi reissue (partial index)

- **Skenario Masalah:** Menerbitkan sertifikat baru sebelum menonaktifkan yang lama melanggar
  `ux_certificates_active_enrollment`.
- **Urutan wajib di dalam satu transaksi:**
  1. `UPDATE certificates SET status='diganti' WHERE id = :lama`.
  2. Terbitkan sertifikat baru (`status='aktif'`) melalui `CertificateIssuer`.
  3. `UPDATE certificates SET replaced_by_id = :baru WHERE id = :lama`.
  4. `UPDATE certificate_reissues SET status='selesai', new_certificate_id = :baru`.
  5. Tulis `REISSUE` dan `REPLACE_CERTIFICATE`.
- **Rollback:** bila langkah mana pun gagal, transaksi dibatalkan dan PDF yang sudah tersimpan
  dihapus secara eksplisit (kompensasi berkas, karena filesystem tidak ikut rollback).

#### 5. Penerbitan massal dan kegagalan terisolasi

- **Skenario Masalah:** Satu peserta bermasalah menggagalkan seluruh angkatan.
- **Implementasi:** `issueBatch` memproses per enrollment (`chunkById(50)`) dan memanggil `issue()`
  yang membuka transaksi sendiri. Hasil `errors` dikumpulkan per ID enrollment.
- **Risiko yang dinyatakan:** `QueryException` karena balapan unique tidak ditangkap oleh
  controller (hanya `ValidationException`), sehingga dapat menghasilkan 500. Perbaikan dijadwalkan
  pada §8 Sprint 1.
- **Batas ukuran:** tidak ada batas eksplisit; angkatan besar memperpanjang waktu respons karena
  render PDF sinkron. Ambang aman berada di §7.8-14.

### 5.3 Arsitektur & Spesifikasi Tumpukan Teknologi

```text
+---------------------------------------------+
|              CLIENT (BROWSER)               |
|  Blade + Tailwind CSS 4 + vanilla JS        |
+----------------------+----------------------+
                       v  HTTP (session cookie)
+---------------------------------------------+
|              APPLICATION (PHP 8.2+)         |
|  Laravel 12 · Controller · Service · Dompdf |
|  Endroid QR · Maatwebsite Excel             |
+----------------------+----------------------+
                       v
+---------------------------------------------+
|           DATA & FILE STORAGE               |
|  SQLite (default) · storage/app/private     |
|  sessions/cache/queue di database           |
+---------------------------------------------+
```

| Layer / Domain | Teknologi Terpilih | Justifikasi Teknis |
| :--- | :--- | :--- |
| Framework | Laravel 12 (PHP ^8.2) | Sudah menjadi basis kode; menyediakan session auth, validasi, migrasi, dan scheduler yang dipakai |
| Database | SQLite (default `DB_CONNECTION=sqlite`) | Sederhana untuk satu server; mendukung partial unique index dan trigger yang menjadi inti aturan satu-sertifikat-aktif. **Batasan:** satu penulis; WAL belum diaktifkan (§7.8-13) |
| Tampilan | Blade + Tailwind CSS 4 + Vite 7 | Tanpa SPA; halaman server-rendered cukup untuk frekuensi pemakaian. Tidak ada Livewire/Inertia |
| Interaksi | Vanilla JS (`resources/js/app.js`) | Hanya sidebar mobile, overlay, Escape, dismiss flash. Tidak ada state client yang kompleks |
| PDF sertifikat | `barryvdh/laravel-dompdf` | Render HTML → A4 landscape; tidak butuh biner eksternal |
| PDF laporan | `barryvdh/laravel-dompdf` | Sama; memakai view `admin.reports.graduation-pdf` |
| QR | `endroid/qr-code` | PNG data URI, mudah disisipkan ke HTML PDF |
| Excel | `maatwebsite/excel` 4 | Ekspor `FromCollection` + `WithHeadings` + `WithMapping` |
| Penyimpanan berkas | Disk `local` (`storage/app/private`) | PDF dan tanda tangan tidak boleh dapat diakses langsung dari web |
| Autentikasi | Session Laravel + middleware `role` | Dua peran tetap; tidak perlu paket permission |
| Rate limiting | `throttle` bawaan Laravel | Cukup untuk login dan verifikasi publik pada skala satu lembaga |
| Pengujian | PHPUnit 11 + SQLite `:memory:` | 91 metode uji pada 20 file; `RefreshDatabase` |
| Linter/CI | Laravel Pint + GitHub Actions | `composer audit`, `pint --test`, `php artisan test`, `npm run build` |

---

## 6. Standar Desain Antarmuka Global

### 6.1 Pedoman Tampilan Data Kosong

1. Gunakan komponen `x-empty-state` (ikon opsional, judul wajib, deskripsi, slot aksi).
2. Empty state tidak boleh menyembunyikan filter aktif; pengguna harus tahu mengapa kosong.
3. Untuk hasil pencarian kosong, tawarkan aksi "Reset filter".

| Halaman / Komponen | Teks Judul & Deskripsi | Tombol Aksi (CTA) |
| :--- | :--- | :--- |
| Program (`/admin/programs`) | "Belum ada program" — "Tambahkan program pelatihan pertama untuk mulai membuat angkatan." | "Tambah program" |
| Angkatan (`/admin/batches`) | "Belum ada angkatan" — "Angkatan menghubungkan program dengan peserta." | "Tambah angkatan" |
| Peserta (`/admin/participants`) | "Tidak ada peserta yang cocok" — "Ubah kata kunci NIK/nama atau filter tahun/angkatan." | "Reset filter" |
| Sertifikat (`/admin/certificates`) | "Belum ada sertifikat" — "Pilih angkatan lalu terbitkan sertifikat peserta yang lulus." | "Tampilkan angkatan" |
| Penerbitan ulang (`/admin/reissues`) | "Belum ada permohonan" — "Permohonan dibuat dari nomor sertifikat yang masih aktif." | "Ajukan penerbitan ulang" |
| Pengguna (`/admin/users`) | "Belum ada pengguna" — "Tambahkan akun admin atau staf arsip." | "Tambah pengguna" |
| Retensi (`/admin/retention`) | "Belum ada kebijakan" — "Kebijakan menentukan kapan alumni diarsipkan." | "Tambah kebijakan" |
| Verifikasi publik (`/verify`) | "Masukkan nomor sertifikat" — "Contoh format: PEL/2026/0001." | "Periksa" |

### 6.2 Standar Navigasi Tabel, Pencarian & Paginasi

- **Paginasi default:** 15 baris untuk program, angkatan, sertifikat, reissue, pengguna; 20 baris
  untuk pencarian peserta.
- **Opsi ukuran halaman:** belum ada pemilih ukuran; ukuran tetap per halaman. Menambah pemilih
  ukuran adalah `Should Have` dan tidak termasuk MVP.
- **Pencarian:** dikirim lewat form (tombol/submit), **tanpa debounce** dan tanpa permintaan
  otomatis. Query string dipertahankan (`withQueryString`).
- **Filter standar per modul:**

| Modul | Filter |
| :--- | :--- |
| Peserta | NIK, nama, tahun, angkatan |
| Sertifikat | Kata kunci nomor/nama, status, angkatan |
| Penerbitan ulang | Kata kunci nomor/nama, status |
| Rekap kelulusan | Tanggal selesai dari–sampai |
| Program/Angkatan/Pengguna/Retensi | Tanpa filter; hanya paginasi |

1. Tabel wajib memakai `.table-shell` + `.data-table` agar header, garis, dan hover konsisten.
2. Kolom aksi selalu di kanan; aksi destruktif memakai gaya `btn-danger` dan konfirmasi.
3. Status ditampilkan sebagai badge (`badge-valid`, `badge-pending`, `badge-cancelled`,
   `badge-info`, `badge-neutral`), bukan teks bebas.

### 6.3 Panduan Tata Letak Antarmuka Kritis

**Layout A — Hasil verifikasi publik.** Kolom yang menentukan keputusan: status, nomor, nama,
program, angkatan, tahun, tanggal terbit. Tidak ada data pribadi lain.

```text
+---------------------------------------------------------------+
|  [ e-ARSIP ]                          Verifikasi · Beranda    |
+---------------------------------------------------------------+
|  Nomor sertifikat                                             |
|  +-------------------------------------------+  [ Periksa ]   |
|                                                               |
|  +---------------------------------------------------------+  |
|  | STATUS: VALID            (badge hijau)                  |  |
|  | Nomor      PEL/2026/0001                                |  |
|  | Nama       Budi Santoso                                 |  |
|  | Program    Pelatihan Kepemimpinan Dasar                 |  |
|  | Angkatan   2026-01 · 2026                               |  |
|  | Terbit     10 Februari 2026                             |  |
|  +---------------------------------------------------------+  |
|  Catatan: halaman ini tidak menampilkan NIK, alamat, email.  |
+---------------------------------------------------------------+
```

**Layout B — Penerbitan sertifikat per angkatan.** Kolom yang dibutuhkan: nama peserta, status
kelulusan, status sertifikat, aksi. Kuota dan nomor angkatan ditampilkan di header.

```text
+---------------------------------------------------------------+
|  Sertifikat                          [ Pilih angkatan  v ]    |
|  Angkatan 2026-01 · Program PEL · Kuota 30                    |
+---------------------------------------------------------------+
|  [ Terbitkan semua peserta lulus ]                            |
|                                                               |
|  Nama              Kelulusan    Sertifikat       Aksi         |
|  Budi Santoso      Lulus        Belum terbit     [Terbitkan]  |
|  Siti Aminah       Lulus        PEL/2026/0002    [Unduh]      |
|  Rudi Hartono      Tidak lulus  —                —            |
+---------------------------------------------------------------+
```

**Layout C — Keputusan penerbitan ulang.** Kolom yang dibutuhkan penyetuju: nomor asal, peserta,
alasan, pengaju, status, dan catatan keputusan.

```text
+---------------------------------------------------------------+
|  Penerbitan Ulang #4                          Status: DIAJUKAN|
+---------------------------------------------------------------+
|  Sertifikat asal  PEL/2026/0001                               |
|  Peserta          Budi Santoso                                |
|  Alasan           Sertifikat rusak terkena air                |
|  Diajukan oleh    Staf Arsip (staf@arsip.test)                |
|  Tanggal          14 Desember 2026 09:12                      |
+---------------------------------------------------------------+
|  Catatan keputusan                                            |
|  +---------------------------------------------------------+  |
|  |                                                         |  |
|  +---------------------------------------------------------+  |
|  [ Setujui ]   [ Tolak ]     <- tombol tolak mewajibkan isi   |
+---------------------------------------------------------------+
```

---

## 7. Analisis Kebutuhan Non-Fungsional

### 7.1 Matriks Kalimat Harapan Kebutuhan Non-Fungsional

| ID NFR | Kategori | Parameter Perilaku | Kalimat Harapan untuk Tim Implementasi | Metrik Pengujian & Ambang Batas |
| :--- | :--- | :--- | :--- | :--- |
| **NFR-SEC-01** | Keamanan | Otorisasi route | Setiap route non-publik harus memakai `auth`, dan route administratif harus memakai `role` yang tepat; tidak ada route yang bergantung pada penyembunyian menu. | 100% route pada `php artisan route:list` memiliki middleware `auth` atau `role`; 0 route admin tanpa `role` (kecuali modul operasional yang sengaja dibuka untuk staf, tercatat di §3.2) |
| **NFR-SEC-02** | Keamanan | Kata sandi | Kata sandi disimpan hanya sebagai hash dan panjang minimumnya sama di seluruh jalur. | `password` bukan plaintext pada database; satu nilai minimum berlaku pada formulir, ubah sandi, dan command; 0 akun dengan hash di luar algoritma yang dikonfigurasi |
| **NFR-SEC-03** | Keamanan | Pembatasan laju | Login dan verifikasi publik tidak boleh dapat dipakai untuk brute force. | Login ≤5/menit/IP; verifikasi POST/API ≤20/menit/IP; GET ≤60/menit/IP; diuji dengan request berulang |
| **NFR-SEC-04** | Keamanan | Header HTTP | Semua respons membawa header keamanan; HSTS hanya pada HTTPS. | `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, `X-Permitted-Cross-Domain-Policies` ada pada web dan API; `Strict-Transport-Security` ada saat `isSecure()` |
| **NFR-SEC-05** | Privasi | Data publik | Halaman dan API verifikasi tidak boleh membocorkan data pribadi. | 0 kemunculan NIK, alamat, email, no telepon pada HTML/JSON verifikasi; diuji dengan pemeriksaan respons |
| **NFR-AUD-01** | Integritas | Audit append-only | Baris audit tidak dapat diubah atau dihapus dari aplikasi maupun SQL langsung. | `UPDATE`/`DELETE` pada `audit_logs` gagal dengan pesan `audit_logs bersifat append-only` |
| **NFR-AVAIL-01** | Ketersediaan | Operasional | Sistem tersedia pada jam kerja dengan satu server aplikasi; target bersifat **operasional**, bukan kontraktual. | Uptime bulanan ≥99% pada jam kerja (08.00–16.00 Asia/Jakarta), dihitung dari health check `/up` |
| **NFR-PERF-01** | Kinerja | Halaman daftar | Halaman daftar dengan 15–20 baris harus selesai dirender dalam waktu yang dapat diterima pada 1 pengguna. | P95 ≤1.000 ms pada dataset 10.000 enrollment (belum diuji) |
| **NFR-PERF-02** | Kinerja | Verifikasi publik | Verifikasi harus terasa instan bagi publik. | P95 ≤500 ms pada 10 permintaan/detik; bila gagal, turunkan cakupan query atau tambah index |
| **NFR-PERF-03** | Kinerja | Penerbitan massal | Penerbitan massal tidak boleh memblokir aplikasi lebih dari batas yang disepakati. | 30 sertifikat selesai ≤120 detik; 100 sertifikat ≤10 menit (belum diuji; batas final §7.8-14) |
| **NFR-REL-01** | Keandalan | Konsistensi berkas | Tidak boleh ada baris `certificates` tanpa PDF, atau PDF tanpa baris. | 0 yatim setelah rollout; pemindaian berkala `file_path` vs disk |
| **NFR-REL-02** | Keandalan | Kegagalan terisolasi | Kegagalan satu peserta pada penerbitan massal tidak menggagalkan seluruh angkatan. | Jumlah `failed` dilaporkan per enrollment; `issued + skipped + failed` = total kandidat |
| **NFR-USE-01** | Kegunaan | Pesan kesalahan | Pesan yang dilihat pengguna harus dapat ditindaklanjuti dan berbahasa Indonesia. | Validasi inti berbahasa Indonesia (FormRequest dan `withErrors`); 0 pesan bawaan Inggris pada alur utama |
| **NFR-USE-02** | Aksesibilitas | Fokus & navigasi | Pengguna keyboard harus dapat mengoperasikan seluruh alur tanpa mouse. | Fokus terlihat (`focus-visible` outline), skip-link ada, semua tombol ikon memiliki `aria-label` |
| **NFR-MAINT-01** | Pemeliharaan | Kualitas kode | Perubahan harus lolos linter dan seluruh uji sebelum merge. | `composer ci` hijau; 91 metode uji lulus; `npm run build` sukses |
| **NFR-MAINT-02** | Pemeliharaan | Portabilitas database | Skema harus dapat dipindahkan ke PostgreSQL tanpa mengubah model domain. | Tidak ada tipe data non-portabel di luar partial index/trigger yang didokumentasikan; 0 ketergantungan MySQL-only |

### 7.2 Keandalan, Ketersediaan & Pemeliharaan

- **SLA:** operasional, bukan kontraktual. Tidak ada redundansi, load balancer, atau replika.
  Satu server menjalankan web, worker (belum dipakai), scheduler, dan database SQLite.
- **Maintenance window:** belum ditetapkan. Usulan: di luar 08.00–16.00 Asia/Jakarta, dengan
  pemberitahuan ≥1 hari untuk migrasi. Keputusan di §7.8-2.
- **Offline fallback:** tidak ada. Aplikasi memerlukan server pusat; tidak ada sinkronisasi luring.
  Halaman verifikasi publik pun tidak di-cache untuk pemakaian luring.
- **Recovery:** bergantung pada backup (§7.5) yang saat ini belum otomatis.

### 7.3 Tolok Ukur Kinerja Sistem

| Jenis Operasi | Target Latensi (P95) | Kondisi Pengujian Beban |
| :--- | :--- | :--- |
| Verifikasi nomor (web) | ≤500 ms | 10 permintaan/detik, 60 detik, data 10.000 sertifikat |
| Verifikasi API | ≤300 ms | 20 permintaan/detik, 60 detik, data 10.000 sertifikat |
| Halaman daftar sertifikat | ≤1.000 ms | 1 pengguna, 15 baris, data 10.000 sertifikat |
| Halaman pencarian peserta | ≤1.500 ms | 1 pengguna, filter nama parsial, data 10.000 enrollment |
| Terbitkan 1 sertifikat | ≤5.000 ms | 1 pengguna; termasuk render PDF |
| Terbitkan 30 sertifikat | ≤120.000 ms | 1 pengguna; dijalankan sinkron |
| Ekspor rekap 50 baris | ≤10.000 ms | 1 pengguna; XLSX dan PDF |

> Seluruh angka pada tabel ini adalah **target**, bukan hasil pengukuran. Belum ada uji beban pada
> repositori. Status: **belum diuji**.

### 7.4 Aksesibilitas & Kompatibilitas Peramban

- **Kontras & tipografi:** token warna pada `resources/css/app.css`; teks utama `--color-ink`
  di atas `--color-chalk`. Rasio kontras belum diaudit dengan alat; status **belum diuji**.
- **Ukuran teks minimum:** tidak ditetapkan secara eksplisit; kelas terkecil yang dipakai adalah
  `text-[0.6rem]` untuk label navigasi. Keputusan ukuran minimum di §7.8-15.
- **Bentuk fokus:** `outline: 2px solid var(--color-brass)` dengan offset 2px pada elemen
  interaktif; skip-link "Lewati ke konten" tersedia di layout backoffice.
- **Gerak:** `prefers-reduced-motion` menonaktifkan animasi.
- **Perangkat terkecil yang nyata:** belum ditentukan. Halaman publik diasumsikan dibuka dari
  ponsel layar 360 px; backoffice dari desktop. Matriks peramban (Chrome/Edge/Firefox/Safari)
  belum diuji. Status: **belum diuji**; keputusan di §7.8-15.
- **Dependensi eksternal:** font Fraunces, Plus Jakarta Sans, dan IBM Plex Mono dimuat dari Google
  Fonts CDN. Bila jaringan lembaga memblokir CDN, tampilan jatuh ke font sistem (fallback ada),
  tetapi tidak ada jaminan visual. Keputusan self-host di §7.8-15.

### 7.5 Strategi Pencadangan & Pemulihan Bencana

| Aspek | Kondisi Saat Ini | Target Wajib |
| :--- | :--- | :--- |
| Frekuensi backup | **Belum ada backup otomatis** (ARSIP-021 belum dikerjakan) | Harian + sebelum migrasi |
| Metode | README menyarankan `sqlite3 .backup` atau Litestream | `sqlite3 .backup` terjadwal atau Litestream; jangan menyalin berkas saat WAL aktif |
| Retensi | Tidak ada | 7 harian + 4 mingguan + 12 bulanan |
| RPO | Tidak terdefinisi | ≤24 jam (usulan) |
| RTO | Tidak terdefinisi | ≤4 jam (usulan) |
| Lokasi | Tidak ada | **Di luar host aplikasi** (object storage / server lain) |
| Uji restore | Tidak pernah | Minimal 1 kali sebelum go-live, lalu per kuartal; catat hasilnya |
| Berkas PDF | Tidak ikut backup otomatis | Sertakan `storage/app/private` dalam backup |

> **Pernyataan jujur:** pada commit `b2a1a20` tidak ada mekanisme backup. Backup yang belum diuji
> restore bukan backup. ARSIP-021 harus menutup ini sebelum status dokumen berubah menjadi
> *Approved for Execution*.

### 7.6 Matriks Ketergantungan Awal & Prasyarat

| Komponen Dependensi | Penanggung Jawab | Target Penyelesaian | Dampak Kritis / Blocker |
| :--- | :--- | :--- | :--- |
| Keputusan §7.8-1 (baseline angka) | Pemilik produk / lembaga | Sprint 0 | OKR dan kriteria penerimaan tidak dapat diverifikasi |
| Keputusan §7.8-2 (target infra & backup) | Pemilik produk + operasi | Sprint 0 | ARSIP-021 tidak dapat dimulai |
| Keputusan §7.8-3 (masa retensi legal) | Pemilik produk / legal | Sprint 0 | Kebijakan retensi saat ini disisipkan migrasi, bukan keputusan |
| Keputusan §7.8-4 (nilai per komponen) | Pemilik produk | Sprint 1 | Skema `assessments`/`grades` menganggur; laporan hanya memakai `nilai_akhir` |
| Keputusan §7.8-5 (panjang kata sandi) | Pemilik produk | Sprint 1 | Inkonsistensi keamanan 8 vs 12 karakter |
| Keputusan §7.8-6 (hak template sertifikat) | Pemilik produk | Sprint 1 | Staf dapat mengubah tanda tangan penandatangan |
| Keputusan §7.8-7 (mitigasi maker-checker) | Pemilik produk | Sprint 1 | Pemisahan tugas dapat dilanggar lewat reset kata sandi |
| Server produksi + domain + sertifikat TLS | Operasi | Sprint 2 | Tidak dapat go-live |
| Layanan backup di luar host | Operasi | Sprint 2 | RPO/RTO tidak terpenuhi |
| Akses Google Fonts atau font self-host | Operasi | Sprint 2 | Tampilan visual saat jaringan membatasi CDN |
| Data lama untuk uji import (Fase 2) | Pemilik produk | Fase 2 | ARSIP-007 tidak dapat diuji |

### 7.7 Panduan Inisialisasi & Data Seeding

1. **Akun pertama:** jalankan `php artisan user:create-admin --name=... --email=... --password=...`.
   Peran yang dibuat adalah `admin`, sudah ada pada enum `UserRole`. Jangan membuat peran baru di
   seeder; peran di luar enum akan gagal atau turun diam-diam.
2. **Urutan seed yang benar** (dipakai `DemoDataSeeder`, hanya lingkungan `local`):
   1. `UserSeeder` → akun `admin@arsip.test` dan `staf@arsip.test` (hanya `local`/`testing`).
   2. `Program` → `Batch` → `TrainingSession`.
   3. `Participant` → `Enrollment`.
   4. `Assessment` → `Grade`.
   5. `CertificateTemplate` → `CertificateNumberSequence` → `Certificate`.
3. **Parameter wajib terisi:** `programs.kode_program` (dipakai sebagai prefix nomor),
   `programs.nilai_min_lulus`, `batches.tahun`, `certificates.template_id`,
   `certificate_templates.file_path`, `certificates.file_hash`.
4. **Saldo/urutan awal:** `certificate_number_sequences.last_number` harus sama dengan nomor
   terakhir yang sudah dipakai. Jika data lama diimpor, set `last_number` ke nomor tertinggi;
   jika tidak, penerbitan berikutnya akan menabrak unique index dan dicoba ulang (maks 3 kali).
5. **Kebijakan retensi:** migrasi `2026_10_27_000018` menyisipkan "Kebijakan Alumni 5 Tahun"
   (`cold_storage`). Ini adalah **data di dalam migrasi skema** — sebuah penyimpangan yang dicatat
   pada `DATABASE_DESIGN_ERD.md` §6 dan wajib dipindahkan ke seeder pada Sprint 2.
6. **Verifikasi setelah seed:** login sebagai admin, buka dashboard, pastikan angka tidak nol bila
   data demo dijalankan; buka `/verify` dengan `PEL/2026/0001`.

### 7.8 Keputusan Bisnis Terbuka

| # | Pertanyaan | Mengapa Memblokir | Target |
| :---: | :--- | :--- | :--- |
| 1 | Berapa baseline terukur untuk setiap pain point di §1.1 (hari kerja, jumlah peserta, jam pencarian, jumlah pengaduan)? | Tanpa baseline, OKR dan kriteria penerimaan hanya asumsi; tidak dapat dibuktikan berhasil | Sprint 0 |
| 2 | Infrastruktur produksi apa yang disetujui (spesifikasi server, domain, TLS, lokasi backup), dan siapa pemilik operasinya? | ARSIP-021 belum dikerjakan; sistem belum memiliki backup maupun HTTPS teruji | Sprint 0 |
| 3 | Berapa masa retensi data alumni yang sah menurut kebijakan lembaga, dan apakah aksi akhirnya `cold_storage` atau `hapus_lembut`? | Saat ini 5 tahun + `cold_storage` disisipkan oleh migrasi, bukan keputusan pemilik data | Sprint 0 |
| 4 | Apakah `nilai_akhir` tetap diinput manual, atau sistem harus menghitung dari `assessments`/`grades` berbobot? | Dua sumber kebenaran nilai; laporan dan kelulusan dapat berbeda dari ERD | Sprint 1 |
| 5 | Panjang minimum kata sandi: 8 (formulir saat ini) atau 12 (command admin dan README)? | Kebijakan keamanan tidak konsisten dan tidak dapat diuji | Sprint 1 |
| 6 | Apakah `staf_arsip` boleh mengubah template/tanda tangan sertifikat? | Route mengizinkan staf, menu menyembunyikannya, README menyebut admin. Ini kontrol keamanan, bukan kosmetik | Sprint 1 |
| 7 | Bagaimana mencegah admin mengambil alih akun staf untuk melewati pemisahan tugas reissue (mis. larangan reset kata sandi pengguna lain, reset lewat email, audit wajib, pemberitahuan)? | Tanpa jawaban, maker-checker belum terbukti | Sprint 1 |
| 8 | Berapa lama `verification_logs` (memuat IP dan input pengguna) disimpan, dan bolehkah dipangkas otomatis? | Log tumbuh tanpa batas dan menyimpan data pribadi | Sprint 2 |
| 9 | Apakah import data lama (ARSIP-007) masuk MVP atau Fase 2, dan dari format apa? | Tabel `data_imports` menganggur; menentukan apakah §1.4 berubah | Sprint 2 |
| 10 | Apakah pembatalan sertifikat (status `dibatalkan` + alasan) masuk MVP atau Fase 2? | Kolom dan tampilan verifikasi sudah mendukung, tetapi tidak ada cara membatalkan | Sprint 2 |
| 11 | Apakah waktu perubahan `status_kelulusan` perlu disimpan agar metrik siklus penerbitan dapat dihitung? | Tanpa kolom waktu, metrik North Star tidak dapat diukur | Sprint 2 |
| 12 | Apakah karakter `%` dan `_` pada kata kunci pencarian harus di-escape? | Hasil pencarian dapat membingungkan dan memicu pemindaian penuh | Sprint 2 |
| 13 | Database produksi: SQLite dengan WAL + `busy_timeout`, atau PostgreSQL/MySQL? | SQLite satu penulis; `journal_mode` dan `busy_timeout` saat ini `null` | Sprint 0 |
| 14 | Berapa ukuran angkatan maksimum yang harus didukung penerbitan massal sinkron, dan apakah perlu antrean? | Menentukan apakah `queue` harus diaktifkan dan batas waktu respons | Sprint 2 |
| 15 | Ukuran teks minimum, target kontras, perangkat terkecil, dan apakah font boleh dimuat dari Google CDN? | Standar aksesibilitas dan kompatibilitas belum dapat diuji | Sprint 2 |

> Keputusan yang sudah dijawab **tetap disimpan** di tabel ini dengan tanggal dan jawabannya, agar
> riwayat keputusan tidak hilang saat dokumen direvisi.

---

## 8. Jadwal Rilis & Pembagian Sprint

```text
[Sprint 0: Keputusan & Bukti Teknis] (Durasi: 1 Minggu)
├── Jawab §7.8-1, -2, -3, -13 (baseline, infra, retensi, database)
├── Spike: ukur 30 sertifikat sinkron pada perangkat target (dompdf + SQLite)
├── Spike: uji restore `sqlite3 .backup` di host terpisah
└── UAT-0: dokumen disetujui menjadi "Approved for Execution"

[Sprint 1: Penutupan Celah Otorisasi & Konsistensi] (Durasi: 2 Minggu)
├── KF-SERT-07: batasi template ke admin sesuai §7.8-6
├── KF-AUTH-02/KF-ADM-01: satukan kebijakan kata sandi (§7.8-5)
├── KF-ADM-02: mitigasi maker-checker (§7.8-7) + audit reset kata sandi
├── Tangani QueryException pada penerbitan massal (NFR-REL-02)
├── Audit untuk CRUD program/angkatan/peserta dan perubahan nilai
└── UAT-1: matriks RBAC §3.2 diuji per peran, termasuk jalur penolakan

[Sprint 2: Kesiapan Produksi] (Durasi: 2 Minggu)
├── ARSIP-021: server produksi, TLS, cron `schedule:run`, `APP_ENV=production`
├── Backup harian ke lokasi luar host + uji restore terdokumentasi (NFR §7.5)
├── SQLite WAL + `busy_timeout` (atau migrasi engine sesuai §7.8-13)
├── Pindahkan seed kebijakan retensi dari migrasi ke seeder
├── Header `Content-Security-Policy` + trusted proxy (bila di belakang reverse proxy)
└── UAT-2: restore drill, verifikasi publik setelah HTTPS, cek header keamanan

[Sprint 3: Integritas Data & Fase 2 Awal] (Durasi: 2 Minggu)
├── §7.8-4: nilai per komponen atau hapus `assessments`/`grades` dari lingkup
├── KF-SERT: pembatalan sertifikat (bila §7.8-10 = MVP)
├── ARSIP-007: import data lama (bila §7.8-9 = MVP)
├── Retensi log verifikasi (bila §7.8-8 diputuskan)
└── UAT-3: rekonsiliasi data hasil import / pembatalan

[Fase 2: Peta Jalan Masa Depan]
├── Antrean penerbitan massal (bila §7.8-14 menuntut)
├── Notifikasi email/WhatsApp untuk reissue
├── FTS5 untuk pencarian nama berskala besar
├── Tanda tangan kriptografis/PKI
└── Multi-lembaga
```

**Aturan roadmap yang dipatuhi**

- Sprint 1 tidak memakai komponen yang baru dibangun di Sprint 2.
- Komponen paling berisiko (penerbitan PDF sinkron + SQLite satu penulis) mendapat spike di
  Sprint 0 **sebelum** implementasi penyempurnaannya.
- UAT hadir di setiap sprint, bukan hanya di akhir.
- Seluruh keputusan §7.8 yang memblokir muncul di §7.6 dengan pemilik dan target.

---

## Lampiran A. Kepatuhan Implementasi v1.0

Kolom **Status** menyatakan kesesuaian kode pada commit `b2a1a20` terhadap PRD ini:
`Sesuai`, `Sebagian`, `Belum`, atau `Berbeda`.

| KF | Status | Bukti / Catatan |
| :--- | :---: | :--- |
| KF-AUTH-01 | Sesuai | `AuthController`, `throttle:5,1`, `AuditLogger` |
| KF-AUTH-02 | Sebagian | `UpdatePasswordRequest` memakai `min:8`, berbeda dari `user:create-admin` (`min:12`) |
| KF-AUTH-03 | Sesuai | `EnsureUserIsActive` |
| KF-ADM-01 | Sebagian | CRUD ada; reset kata sandi pengguna lain tidak diaudit sebagai aksi khusus |
| KF-ADM-02 | Sebagian | Self-demote/self-deactivate dicegah; mitigasi maker-checker belum ada |
| KF-PRG-01 | Sesuai | `TrainingController` |
| KF-BTC-01 | Sesuai | `TrainingController` |
| KF-BTC-02 | Sebagian | Pertemuan dapat ditambah; belum ada edit/hapus pertemuan |
| KF-PES-01 | Sesuai | `storeEnrollment` + transaksi |
| KF-PES-02 | Sebagian | Pencarian ada; wildcard tidak di-escape |
| KF-ABS-01 | Sesuai | `updateAttendance` |
| KF-NIL-01 | Sesuai | `updateScore`; audit perubahan nilai belum ada |
| KF-SERT-01 | Sesuai | `CertificateIssuer::issue` |
| KF-SERT-02 | Sesuai | `issueBatch`; `QueryException` belum ditangani controller |
| KF-SERT-03 | Sesuai | `CertificateNumberGenerator` |
| KF-SERT-04 | Sesuai | `CertificatePdfRenderer`; hash diverifikasi saat unduh → 409 + audit `HASH_MISMATCH` bila berbeda |
| KF-SERT-05 | Sesuai | `CertificateQrCode` + `qr_token` |
| KF-SERT-06 | Sesuai | `AdminCertificateController::download` |
| KF-SERT-07 | **Berbeda** | Route mengizinkan `staf_arsip`, sedangkan PRD menargetkan admin (§7.8-6) |
| KF-VRF-01 | Sesuai | `CertificateVerificationController` |
| KF-VRF-02 | Sesuai | `showByToken` |
| KF-VRF-03 | Sesuai | `Api\CertificateVerificationController` |
| KF-VRF-04 | Sesuai | `VerificationLogger`; retensi log belum ditetapkan |
| KF-RIL-01 | Sesuai | `CertificateReissueService::create` |
| KF-RIL-02 | Sesuai | `approve`/`reject` + `ensureDifferentApprover` |
| KF-RIL-03 | Sesuai | `complete` + urutan transaksi |
| KF-RPT-01 | Sesuai | `GraduationReportController::reportRows` |
| KF-RPT-02 | Sesuai | XLSX + PDF + audit `EXPORT` |
| KF-RET-01 | Sesuai | `RetentionPolicyController`; seed di migrasi (penyimpangan) |
| KF-RET-02 | Sesuai | `ArchiveAlumni`; mencakup lulus, `mengundurkan_diri`, `dibatalkan`; `tidak_lulus` diperlakukan biasa. 4 test baru |
| KF-RET-03 | Sebagian | Restore lewat retensi mengosongkan `archived_at`; restore lewat pendaftaran tidak |
| KF-DASH-01 | Sesuai | `DashboardController` |
| KF-AUD-01 | Sesuai | Trigger append-only; mutasi program, angkatan, pendaftaran, pertemuan, absensi, dan nilai kini diaudit. Reset kata sandi pengguna lain masih menunggu §7.8-7 |
| KF-AUD-02 | Sesuai | `verification_logs` |

**Celah yang wajib ditutup sebelum go-live (dari Lampiran A):**

1. KF-SERT-07 — batasi template ke admin.
2. KF-AUTH-02/KF-ADM-01 — satukan panjang kata sandi.
3. KF-ADM-02 — mitigasi pengambilalihan akun untuk maker-checker.
4. KF-SERT-02/NFR-REL-02 — tangani `QueryException` pada penerbitan massal.
5. KF-RET-03 — restore lewat pendaftaran harus mengosongkan `archived_at`/`storage_tier`.

**Sudah ditutup pada v1.1 (audit keamanan 2026-12-14):**

- KF-AUD-01 — mutasi program, angkatan, pendaftaran, pertemuan, absensi, dan nilai kini diaudit.
- KF-SERT-04 — hash PDF diverifikasi saat unduh; ketidakcocokan menghasilkan 409 dan `HASH_MISMATCH`.
- Ketergantungan rentan — 41 paket diperbarui; `composer audit --locked` bersih.

---

## Lampiran B. Inventaris Route

Sumber: `routes/web.php`, `routes/api.php`. Middleware ditulis apa adanya.

| Method | Path | Middleware | Handler |
| :--- | :--- | :--- | :--- |
| GET | `/` | — | `Route::view('home')` |
| GET | `/verify` | `throttle:60,1` | `CertificateVerificationController@index` |
| POST | `/verify` | `throttle:20,1` | `CertificateVerificationController@check` |
| GET | `/verify/s/{token}` | `throttle:60,1` | `CertificateVerificationController@showByToken` |
| GET | `/api/verify` | `throttle:20,1` | `Api\CertificateVerificationController` |
| GET | `/login` | `guest` | `AuthController@showLogin` |
| POST | `/login` | `guest`, `throttle:5,1` | `AuthController@login` |
| POST | `/logout` | `auth` | `AuthController@logout` |
| GET | `/dashboard` | `auth` | `DashboardController` |
| GET | `/profile` | `auth` | `ProfileController@edit` |
| PUT | `/profile/password` | `auth` | `ProfileController@updatePassword` |
| GET/POST | `/admin/programs` | `auth` | `TrainingController@programs/storeProgram` |
| GET | `/admin/programs/create` | `auth` | `TrainingController@createProgram` |
| GET/PUT/DELETE | `/admin/programs/{program}` | `auth` | `TrainingController@editProgram/updateProgram/destroyProgram` |
| GET/POST | `/admin/batches` | `auth` | `TrainingController@batches/storeBatch` |
| GET | `/admin/batches/create` | `auth` | `TrainingController@createBatch` |
| GET/PUT/DELETE | `/admin/batches/{batch}` | `auth` | `TrainingController@showBatch/updateBatch/destroyBatch` |
| POST | `/admin/batches/{batch}/enrollments` | `auth` | `TrainingController@storeEnrollment` |
| POST | `/admin/batches/{batch}/sessions` | `auth` | `TrainingController@storeSession` |
| PUT | `/admin/batches/{batch}/sessions/{session}/attendance` | `auth` | `TrainingController@updateAttendance` |
| PUT | `/admin/batches/{batch}/enrollments/{enrollment}/score` | `auth` | `TrainingController@updateScore` |
| GET | `/admin/participants` | `auth` | `TrainingController@participants` |
| GET | `/admin/reports/graduation` | `auth`, `role:admin,staf_arsip` | `GraduationReportController@index` |
| GET | `/admin/reports/graduation/{format}` | `auth`, `role:admin,staf_arsip` | `GraduationReportController@export` |
| GET/POST | `/admin/reissues` | `auth`, `role:admin,staf_arsip` | `AdminCertificateReissueController@index/store` |
| GET | `/admin/reissues/create` | `auth`, `role:admin,staf_arsip` | `AdminCertificateReissueController@create` |
| GET | `/admin/reissues/{reissue}` | `auth`, `role:admin,staf_arsip` | `AdminCertificateReissueController@show` |
| POST | `/admin/reissues/{reissue}/process` | `auth`, `role:admin,staf_arsip` | `AdminCertificateReissueController@process` |
| GET | `/admin/certificates` | `auth`, `role:admin,staf_arsip` | `AdminCertificateController@index` |
| GET/PUT | `/admin/certificate-template` | `auth`, `role:admin,staf_arsip` | `AdminCertificateTemplateController@edit/update` |
| POST | `/admin/certificates/batch` | `auth`, `role:admin,staf_arsip` | `AdminCertificateController@storeBatchRequest` |
| POST | `/admin/enrollments/{enrollment}/certificate` | `auth`, `role:admin,staf_arsip` | `AdminCertificateController@store` |
| POST | `/admin/batches/{batch}/certificates` | `auth`, `role:admin,staf_arsip` | `AdminCertificateController@storeBatch` |
| GET | `/admin/certificates/{certificate}/download` | `auth`, `role:admin,staf_arsip` | `AdminCertificateController@download` |
| GET/POST | `/admin/retention` | `auth`, `role:admin` | `RetentionPolicyController@index/store` |
| GET | `/admin/retention/create` | `auth`, `role:admin` | `RetentionPolicyController@create` |
| GET/PUT | `/admin/retention/{policy}` | `auth`, `role:admin` | `RetentionPolicyController@edit/update` |
| POST | `/admin/retention/participants/{participant}/restore` | `auth`, `role:admin` | `RetentionPolicyController@restoreParticipant` |
| POST | `/admin/reissues/{reissue}/approve` | `auth`, `role:admin` | `AdminCertificateReissueController@approve` |
| POST | `/admin/reissues/{reissue}/reject` | `auth`, `role:admin` | `AdminCertificateReissueController@reject` |
| GET/POST | `/admin/users` | `auth`, `role:admin` | `AdminUserController@index/store` |
| GET | `/admin/users/create` | `auth`, `role:admin` | `AdminUserController@create` |
| GET/PUT | `/admin/users/{user}` | `auth`, `role:admin` | `AdminUserController@edit/update` |
| PATCH | `/admin/users/{user}/toggle-active` | `auth`, `role:admin` | `AdminUserController@toggleActive` |
| GET | `/up` | — | Health check Laravel |

**Catatan:** tabel di atas menggabungkan beberapa route per baris agar terbaca; jumlah route
individual pada `routes/web.php` adalah 56 dan 1 pada `routes/api.php` (dihitung dari pemanggilan
`Route::get|post|put|patch|delete|view` pada commit `b2a1a20`). Verifikasi ulang dengan
`php artisan route:list` bila ada perubahan.

---

## Lampiran C. Pemetaan FR Tugas → KF PRD

Sumber FR: `materi/Microsoft Word - publish - Kebutuhan Fungsional Studi Kasus Manajemen Kearsipan.docx.pdf`.
Hanya enam FR ini yang dinilai. Status merujuk audit 2026-12-14.

| FR tugas | Kebutuhan | KF PRD yang memenuhi | Status | Tindakan |
| :--- | :--- | :--- | :--- | :--- |
| **FR-01** | Simpan data peserta (pendaftaran, kehadiran, nilai) per angkatan | KF-PES-01, KF-PES-02, KF-ABS-01, KF-NIL-01 | Terpenuhi | Siapkan bukti UAT |
| **FR-02** | Nomor unik + tanda tangan digital yang bisa diverifikasi | KF-SERT-01, KF-SERT-03, KF-SERT-04, KF-SERT-05 | Terpenuhi | Gambar tanda tangan pada sertifikat (tanpa TTE), sesuai keputusan |
| **FR-03** | Halaman publik verifikasi nomor unik | KF-VRF-01, KF-VRF-02, KF-VRF-03, KF-VRF-04 | Terpenuhi | Siapkan bukti UAT |
| **FR-04** | Aturan masa simpan untuk peserta lulus/tidak aktif | KF-RET-01, KF-RET-02, KF-RET-03 | Terpenuhi | `mengundurkan_diri`/`dibatalkan`; `tidak_lulus` biasa |
| **FR-05** | Rekap kelulusan per program/periode | KF-RPT-01, KF-RPT-02 | Terpenuhi | Siapkan bukti UAT |
| **FR-06** | Catat setiap penerbitan ulang | KF-RIL-01, KF-RIL-02, KF-RIL-03, KF-AUD-01 | Terpenuhi | Siapkan bukti UAT |

**Fitur PRD yang tidak termasuk penilaian tugas.** KF-AUTH, KF-ADM, KF-DASH, KF-SERT-02,
KF-SERT-06, KF-SERT-07, KF-PRG-01, KF-BTC-01, KF-BTC-02, KF-AUD-02 adalah fitur pendukung
aplikasi. Fitur itu boleh tetap ada dan dipakai, tetapi **bukan** tambahan yang diminta tugas.

**Dokumen terkait:** [`rencana-implementasi-tugas.md`](../rencana-implementasi-tugas.md) (rencana
minimal) dan [`audit-kesesuaian-tugas.md`](../audit-kesesuaian-tugas.md) (audit lengkap).
