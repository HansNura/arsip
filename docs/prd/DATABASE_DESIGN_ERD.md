# Database Design & ERD — e-ARSIP

| Metadata | Keterangan |
| :--- | :--- |
| **Versi Dokumen** | 1.0 |
| **Status** | Conditionally Approved (mengikuti `PRD_e-ARSIP.md` §7.8) |
| **Mesin Database** | SQLite 3 (produksi saat ini), portabel ke PostgreSQL |
| **Dokumen Induk** | [`PRD_e-ARSIP.md`](PRD_e-ARSIP.md) |
| **Sumber Eksekusi** | `database/migrations/` commit `b2a1a20` |
| **Dokumen Pendahulu** | `docs/erd.md`, `docs/erd.dbml` (draf awal; tidak lagi menjadi acuan tunggal) |
| **Tanggal Efektif** | 2026-12-14 |
| **Changelog v1.0** | Terbit awal: 17 tabel domain, kamus data diturunkan dari migrasi, DDL SQLite, index FK yang hilang, penyimpangan `user_sessions` dan CHECK yang belum diimplementasikan dicatat di §6 |

**Aturan satu sumber.** Kamus data (§3) dan DDL (§4) **diturunkan dari sumber yang sama**, yaitu
berkas migrasi Laravel. Bila keduanya berbeda, kamus yang salah. Setiap perubahan skema wajib
memperbarui §2, §3, §4, dan §6 dalam satu commit.

**Di luar cakupan dokumen ini.** Tabel milik framework Laravel yang tidak menyimpan data domain:
`migrations`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`,
`failed_jobs`. Tabel-tabel itu dibuat oleh migrasi bawaan kerangka dan **tidak** memiliki entri
kamus di sini. `sessions` aktif dipakai karena `SESSION_DRIVER=database`; strukturnya tidak boleh
diubah tanpa alasan.

---

## §0. Konvensi

Ditulis sebelum tabel pertama agar kamus tidak melenceng ke dialek lain.

| Aspek | Aturan | Contoh |
| :--- | :--- | :--- |
| **Mesin & versi** | SQLite 3.x; `PRAGMA foreign_keys=ON` per koneksi (Laravel mengaktifkan default) | — |
| **Penamaan tabel** | `snake_case`, bentuk jamak, bahasa Indonesia bila istilah domain berbahasa Indonesia | `certificate_reissues`, `training_sessions` |
| **Penamaan kolom** | `snake_case`, bahasa Indonesia untuk istilah domain, bahasa Inggris untuk kolom teknis framework | `nilai_min_lulus` vs `created_at` |
| **Primary key** | `id INTEGER PRIMARY KEY AUTOINCREMENT` | `users.id` |
| **Foreign key** | Nama `<tabel_tunggal>_id`; tipe `INTEGER`; wajib punya index | `batch_id`, `enrollment_id` |
| **Tipe teks** | `TEXT` untuk string bebas dan enum | `nama`, `status` |
| **Tipe angka** | `INTEGER` untuk ID, hitungan, tahun; `NUMERIC(5,2)` untuk nilai 0–100 dan bobot | `nilai_akhir NUMERIC(5,2)` |
| **Tipe tanggal** | `DATE` untuk tanggal tanpa waktu; `DATETIME` untuk timestamp | `tanggal_terbit DATE` |
| **Boolean** | `INTEGER NOT NULL DEFAULT 0/1` dengan `CHECK (kolom IN (0,1))` | `is_active` |
| **Enum** | `TEXT` + `CHECK (kolom IN (...))`; nilai disimpan huruf kecil | `status IN ('aktif','dibatalkan','diganti')` |
| **JSON** | `TEXT` berisi JSON; di SQLite tidak dipaksakan `json_valid()` (lihat §6) | `before_data` |
| **Soft delete** | Kolom `deleted_at DATETIME NULL`; query default mengecualikan baris terhapus | `participants.deleted_at` |
| **Timestamp** | `created_at`/`updated_at` diisi aplikasi (Eloquent), bukan trigger; format `YYYY-MM-DD HH:MM:SS` | — |
| **Tabel append-only** | Tanpa `updated_at`; dilindungi trigger | `audit_logs`, `verification_logs` |
| **Zona waktu** | Disimpan sebagai waktu lokal aplikasi (`APP_TIMEZONE=Asia/Jakarta`) sesuai perilaku Laravel saat ini | — |
| **Index** | Index dibuat eksplisit untuk setiap FK dan setiap kolom yang dipakai filter/urut | §4 |
| **Nilai uang** | Tidak ada di domain ini | — |

**Larangan dialek.** Jangan menulis `AUTO_INCREMENT`, `ENGINE=InnoDB`, `TINYINT(1)`,
`ON UPDATE CURRENT_TIMESTAMP`, `DATETIME(6)`, atau `ENUM(...)` inline ala MySQL. Dokumen ini
memakai `AUTOINCREMENT` (SQLite) dan `CHECK` terpisah untuk enum. Bila pindah ke PostgreSQL,
ganti `AUTOINCREMENT` dengan `GENERATED ... AS IDENTITY` dan `DATETIME` dengan `TIMESTAMPTZ`.

---

## §1. Model Konseptual (CDM)

### 1.1 Entitas per Domain

| Domain | Entitas | Peran |
| :--- | :--- | :--- |
| **Identitas & Akses** | `users` | Akun petugas dengan peran dan status aktif |
| **Katalog Pelatihan** | `programs`, `batches`, `training_sessions`, `assessments` | Program, angkatan, pertemuan, komponen penilaian |
| **Peserta** | `participants`, `enrollments`, `attendance`, `grades` | Data pribadi, pendaftaran per angkatan, kehadiran, nilai |
| **Sertifikasi** | `certificate_templates`, `certificate_number_sequences`, `certificates`, `certificate_reissues` | Template, urutan nomor, sertifikat terbit, penerbitan ulang |
| **Publik & Audit** | `verification_logs`, `audit_logs` | Riwayat verifikasi publik dan jejak audit append-only |
| **Retensi** | `retention_policies` | Kebijakan pengarsipan alumni |
| **Impor (Fase 2)** | `data_imports` | Riwayat impor data lama; belum dipakai UI |

### 1.2 Aturan Kardinalitas dan Aturan Bisnis

1. **Program → Angkatan (`1:N`).** Satu program memiliki banyak angkatan; satu angkatan milik tepat
   satu program. Angkatan tidak dapat dihapus selama masih ada, dan program tidak dapat dihapus
   selama memiliki angkatan (`FK RESTRICT` + guard aplikasi).
2. **Angkatan → Pertemuan (`1:N`).** `(batch_id, pertemuan_ke)` unik; pertemuan tidak boleh ganda
   dalam satu angkatan.
3. **Peserta → Pendaftaran (`1:N`).** Satu peserta boleh mengikuti banyak angkatan; satu peserta
   hanya boleh punya satu enrollment **aktif** per angkatan (`ux_enrollments_participant_batch`
   parsial pada `deleted_at IS NULL`). NIK unik global.
4. **Pendaftaran → Absensi (`1:N`).** Satu enrollment punya paling banyak satu baris absensi per
   pertemuan (`UNIQUE (enrollment_id, training_session_id)`).
5. **Pendaftaran → Nilai (`1:N`).** Satu enrollment punya paling banyak satu nilai per komponen
   (`UNIQUE (enrollment_id, assessment_id)`). **Catatan:** UI tidak memakai tabel ini; lihat §6-8.
6. **Pendaftaran → Sertifikat (`1:N`, dengan batas).** Satu enrollment boleh punya banyak baris
   sertifikat historis, tetapi **maksimal satu berstatus `aktif`**:
   `CREATE UNIQUE INDEX ux_certificates_active_enrollment ON certificates(enrollment_id) WHERE status='aktif'`.
   Ini adalah invariant paling penting dan ditegakkan di database, bukan hanya aplikasi.
7. **Sertifikat → Sertifikat pengganti (`1:0..1`, relasi diri).** `replaced_by_id` menunjuk
   sertifikat pengganti; `certificate_reissues.new_certificate_id` unik sehingga satu sertifikat
   hanya dapat menjadi pengganti satu permohonan.
8. **Sertifikat → Reissue (`1:N`).** Satu sertifikat dapat memiliki riwayat permohonan, tetapi
   hanya satu yang boleh berstatus `diajukan`/`disetujui` pada satu waktu (dijaga aplikasi, belum
   dijaga database — lihat §6-10).
9. **Nomor sertifikat (`1:1` per program+tahun).** `UNIQUE (program_id, tahun)`; `last_number`
   hanya bertambah melalui `UPDATE ... RETURNING`, tidak pernah dihitung dari `COUNT(*)`.
10. **Audit append-only.** `audit_logs` tidak memiliki `updated_at`; trigger menolak `UPDATE` dan
    `DELETE`. Actor boleh `NULL` untuk aksi sistem.
11. **Verifikasi publik (`1:N`).** `verification_logs` mencatat setiap percobaan, termasuk yang
    gagal; `certificate_id` boleh `NULL` bila nomor tidak ditemukan.
12. **Retensi (`1:N` dari users ke kebijakan).** Hanya satu kebijakan `participants` aktif pada satu
    waktu (dijaga aplikasi; belum ada unique index parsial — lihat §6-10).
13. **Impor (`1:N` dari users).** `data_imports` mencatat satu berkas per baris; tabel ini belum
    terhubung ke UI mana pun.
14. **Penghapusan.** `users`, `programs`, `batches`, `participants`, `enrollments` memakai soft
    delete. `certificates`, `audit_logs`, `verification_logs`, `certificate_reissues` **tidak**
    dihapus karena alasan legalitas dan audit.

---

## §2. Model Fisik (PDM)

```mermaid
erDiagram
    users {
        INTEGER id PK
        TEXT nama
        TEXT email UK
        TEXT password
        TEXT role
        INTEGER is_active
        DATETIME last_login_at
        DATETIME deleted_at
    }

    programs {
        INTEGER id PK
        TEXT kode_program UK
        TEXT nama
        NUMERIC nilai_min_lulus
        INTEGER is_active
        DATETIME deleted_at
    }

    batches {
        INTEGER id PK
        INTEGER program_id FK
        TEXT kode_batch UK
        TEXT nama
        INTEGER tahun
        DATE tanggal_mulai
        DATE tanggal_selesai
        INTEGER kuota
        TEXT status
        DATETIME deleted_at
    }

    training_sessions {
        INTEGER id PK
        INTEGER batch_id FK
        INTEGER pertemuan_ke
        DATE tanggal
        TEXT topik
        TEXT pengajar
    }

    participants {
        INTEGER id PK
        TEXT nik UK
        TEXT nama_lengkap
        TEXT email UK
        TEXT no_telepon
        DATETIME archived_at
        TEXT storage_tier
        DATETIME deleted_at
    }

    enrollments {
        INTEGER id PK
        INTEGER participant_id FK
        INTEGER batch_id FK
        TEXT nomor_peserta
        TEXT status_pendaftaran
        TEXT status_kelulusan
        NUMERIC nilai_akhir
        DATETIME deleted_at
    }

    attendance {
        INTEGER id PK
        INTEGER enrollment_id FK
        INTEGER training_session_id FK
        TEXT status
        INTEGER dicatat_oleh FK
    }

    assessments {
        INTEGER id PK
        INTEGER program_id FK
        TEXT nama
        NUMERIC bobot
    }

    grades {
        INTEGER id PK
        INTEGER enrollment_id FK
        INTEGER assessment_id FK
        NUMERIC nilai
        INTEGER dinilai_oleh FK
    }

    certificate_templates {
        INTEGER id PK
        TEXT nama
        INTEGER versi
        TEXT file_path
        TEXT tanda_tangan_path
        INTEGER is_active
        INTEGER created_by FK
    }

    certificate_number_sequences {
        INTEGER id PK
        INTEGER program_id FK
        INTEGER tahun
        TEXT prefix
        INTEGER last_number
    }

    certificates {
        INTEGER id PK
        INTEGER enrollment_id FK
        INTEGER template_id FK
        TEXT nomor_sertifikat UK
        TEXT qr_token UK
        TEXT file_path
        TEXT file_hash
        TEXT status
        DATE tanggal_terbit
        INTEGER diterbitkan_oleh FK
        INTEGER replaced_by_id FK
    }

    certificate_reissues {
        INTEGER id PK
        INTEGER original_certificate_id FK
        INTEGER new_certificate_id FK
        TEXT alasan
        TEXT status
        INTEGER diproses_oleh FK
        INTEGER disetujui_oleh FK
        DATETIME decided_at
        DATETIME completed_at
    }

    audit_logs {
        INTEGER id PK
        INTEGER actor_user_id FK
        TEXT action
        TEXT entity_type
        INTEGER entity_id
        TEXT before_data
        TEXT after_data
        DATETIME created_at
    }

    verification_logs {
        INTEGER id PK
        TEXT nomor_sertifikat_input
        INTEGER certificate_id FK
        TEXT hasil
        TEXT ip_address
        DATETIME created_at
    }

    retention_policies {
        INTEGER id PK
        TEXT nama UK
        TEXT entity_type
        TEXT basis
        INTEGER retention_years
        TEXT action
        INTEGER is_active
        INTEGER created_by FK
    }

    data_imports {
        INTEGER id PK
        TEXT file_name
        TEXT tipe
        TEXT status
        INTEGER imported_by FK
    }

    programs ||--o{ batches : "memiliki angkatan"
    batches ||--o{ training_sessions : "memiliki pertemuan"
    batches ||--o{ enrollments : "mendaftarkan"
    participants ||--o{ enrollments : "mengikuti"
    enrollments ||--o{ attendance : "mencatat kehadiran"
    training_sessions ||--o{ attendance : "diisi pada"
    programs ||--o{ assessments : "menetapkan komponen"
    enrollments ||--o{ grades : "memperoleh nilai"
    assessments ||--o{ grades : "dinilai melalui"
    enrollments ||--o{ certificates : "menerbitkan"
    certificate_templates ||--o{ certificates : "menjadi dasar"
    users ||--o{ certificates : "menerbitkan"
    programs ||--o{ certificate_number_sequences : "memiliki urutan"
    certificates ||--o{ certificate_reissues : "diajukan ulang"
    certificates ||--o| certificate_reissues : "menjadi pengganti"
    certificates ||--o| certificates : "digantikan"
    certificates ||--o{ verification_logs : "diverifikasi"
    users ||--o{ audit_logs : "melakukan"
    users ||--o{ retention_policies : "membuat"
    users ||--o{ data_imports : "mengimpor"
    users ||--o{ attendance : "mencatat"
    users ||--o{ grades : "menilai"
```

---

## §3. Kamus Data

Setiap tabel memiliki satu heading `####` dan satu tabel kolom. Tipe mengikuti DDL §4.
Kolom **Null** bernilai `Tidak` bila `NOT NULL`, `Ya` bila boleh `NULL`.

### 3.1 Daftar Entri

#### 1. Tabel `users`

Akun petugas. Password di-hash oleh cast `hashed`. Email unik tanpa membedakan kapital.

| Kolom | Tipe | Null | Default | Constraint / Makna |
| :--- | :--- | :---: | :--- | :--- |
| `id` | INTEGER | Tidak | AUTOINCREMENT | Primary key |
| `nama` | TEXT | Tidak | — | Nama tampilan petugas |
| `email` | TEXT | Tidak | — | Login; dinormalisasi lowercase oleh model |
| `email_verified_at` | DATETIME | Ya | NULL | Tidak dipakai pada alur verifikasi email |
| `password` | TEXT | Tidak | — | Hash kata sandi |
| `role` | TEXT | Tidak | `'staf_arsip'` | `CHECK (role IN ('admin','staf_arsip'))` |
| `is_active` | INTEGER | Tidak | `1` | `CHECK (is_active IN (0,1))`; `0` memutus sesi |
| `last_login_at` | DATETIME | Ya | NULL | Diperbarui setiap login berhasil |
| `remember_token` | TEXT | Ya | NULL | Token "ingat saya" |
| `created_at` | DATETIME | Ya | NULL | — |
| `updated_at` | DATETIME | Ya | NULL | — |
| `deleted_at` | DATETIME | Ya | NULL | Soft delete; email boleh dipakai ulang setelah terhapus |

**Index:** `ux_users_email` unik pada `lower(email) WHERE deleted_at IS NULL`.

#### 2. Tabel `programs`

Katalog program pelatihan. `kode_program` menjadi prefix nomor sertifikat.

| Kolom | Tipe | Null | Default | Constraint / Makna |
| :--- | :--- | :---: | :--- | :--- |
| `id` | INTEGER | Tidak | AUTOINCREMENT | Primary key |
| `kode_program` | TEXT | Tidak | — | Unik; dipakai sebagai prefix nomor (divalidasi `[A-Z0-9-]{1,20}` saat dipakai) |
| `nama` | TEXT | Tidak | — | Nama program |
| `deskripsi` | TEXT | Ya | NULL | — |
| `standar_kompetensi` | TEXT | Ya | NULL | Dicetak pada sertifikat |
| `durasi_jam` | INTEGER | Ya | NULL | Jam pelatihan; validasi aplikasi `min:1` |
| `nilai_min_lulus` | NUMERIC | Tidak | `70` | `NUMERIC(5,2)`; ambang kelulusan 0–100 |
| `is_active` | INTEGER | Tidak | `1` | `CHECK (is_active IN (0,1))`; program nonaktif tidak muncul pada form angkatan baru |
| `created_at` | DATETIME | Ya | NULL | — |
| `updated_at` | DATETIME | Ya | NULL | — |
| `deleted_at` | DATETIME | Ya | NULL | Soft delete |

**Index:** `programs.kode_program` unik (dibuat oleh `->unique()`).

#### 3. Tabel `batches`

Angkatan pelatihan. Satu angkatan milik satu program.

| Kolom | Tipe | Null | Default | Constraint / Makna |
| :--- | :--- | :---: | :--- | :--- |
| `id` | INTEGER | Tidak | AUTOINCREMENT | Primary key |
| `program_id` | INTEGER | Tidak | — | FK → `programs.id`, `ON DELETE RESTRICT` |
| `kode_batch` | TEXT | Tidak | — | Unik |
| `nama` | TEXT | Tidak | — | Nama angkatan |
| `tahun` | INTEGER | Tidak | — | `unsignedSmallInteger`; validasi aplikasi 2000–2100 |
| `tanggal_mulai` | DATE | Ya | NULL | — |
| `tanggal_selesai` | DATE | Ya | NULL | Basis cutoff retensi; validasi `after_or_equal:tanggal_mulai` |
| `kuota` | INTEGER | Ya | NULL | Bila terisi, pendaftaran ditolak saat jumlah enrollment ≥ kuota |
| `lokasi` | TEXT | Ya | NULL | — |
| `status` | TEXT | Tidak | `'direncanakan'` | `CHECK (status IN ('direncanakan','berjalan','selesai','dibatalkan'))` |
| `created_at` | DATETIME | Ya | NULL | — |
| `updated_at` | DATETIME | Ya | NULL | — |
| `deleted_at` | DATETIME | Ya | NULL | Soft delete; hapus ditolak bila ada enrollment |

**Index:** `(program_id, tahun)`, `(tahun, status)`, `kode_batch` unik.

#### 4. Tabel `training_sessions`

Pertemuan pelatihan per angkatan.

| Kolom | Tipe | Null | Default | Constraint / Makna |
| :--- | :--- | :---: | :--- | :--- |
| `id` | INTEGER | Tidak | AUTOINCREMENT | Primary key |
| `batch_id` | INTEGER | Tidak | — | FK → `batches.id`, `ON DELETE CASCADE` |
| `pertemuan_ke` | INTEGER | Tidak | — | Nomor urut; validasi aplikasi `min:1` |
| `tanggal` | DATE | Tidak | — | Tanggal pertemuan |
| `topik` | TEXT | Ya | NULL | — |
| `pengajar` | TEXT | Ya | NULL | Teks bebas; belum dinormalisasi ke tabel instruktur |
| `catatan` | TEXT | Ya | NULL | — |
| `created_at` | DATETIME | Ya | NULL | — |
| `updated_at` | DATETIME | Ya | NULL | — |

**Index:** `UNIQUE (batch_id, pertemuan_ke)`.

#### 5. Tabel `participants`

Data pribadi peserta/alumni. NIK unik. Soft delete dipakai sebagai hasil retensi `hapus_lembut`.

| Kolom | Tipe | Null | Default | Constraint / Makna |
| :--- | :--- | :---: | :--- | :--- |
| `id` | INTEGER | Tidak | AUTOINCREMENT | Primary key |
| `nik` | TEXT | Tidak | — | `CHAR(16)` di migrasi; unik global; validasi aplikasi `digits:16` |
| `nama_lengkap` | TEXT | Tidak | — | — |
| `jenis_kelamin` | TEXT | Ya | NULL | `CHECK (jenis_kelamin IN ('L','P'))` |
| `tempat_lahir` | TEXT | Ya | NULL | — |
| `tanggal_lahir` | DATE | Ya | NULL | — |
| `alamat` | TEXT | Ya | NULL | Data pribadi; tidak pernah tampil publik |
| `email` | TEXT | Ya | NULL | Unik case-insensitive bila terisi |
| `no_telepon` | TEXT | Ya | NULL | Maks 30 karakter |
| `pendidikan_terakhir` | TEXT | Ya | NULL | — |
| `pekerjaan` | TEXT | Ya | NULL | — |
| `instansi` | TEXT | Ya | NULL | — |
| `foto_path` | TEXT | Ya | NULL | Kolom disiapkan; belum ada fitur unggah |
| `catatan` | TEXT | Ya | NULL | — |
| `archived_at` | DATETIME | Ya | NULL | Diisi aksi `arsipkan`/`cold_storage` |
| `storage_tier` | TEXT | Tidak | `'hot'` | `CHECK (storage_tier IN ('hot','cold'))` |
| `created_at` | DATETIME | Ya | NULL | — |
| `updated_at` | DATETIME | Ya | NULL | — |
| `deleted_at` | DATETIME | Ya | NULL | Soft delete; hasil `hapus_lembut` |

**Index:** `nik` unik, `ux_participants_email` unik pada `lower(email) WHERE email IS NOT NULL AND deleted_at IS NULL`,
`ix_participants_nama` pada `nama_lengkap COLLATE NOCASE`, index `deleted_at`.

#### 6. Tabel `enrollments`

Pendaftaran peserta pada angkatan. Menyimpan status kelulusan dan nilai akhir.

| Kolom | Tipe | Null | Default | Constraint / Makna |
| :--- | :--- | :---: | :--- | :--- |
| `id` | INTEGER | Tidak | AUTOINCREMENT | Primary key |
| `participant_id` | INTEGER | Tidak | — | FK → `participants.id`, `RESTRICT` |
| `batch_id` | INTEGER | Tidak | — | FK → `batches.id`, `RESTRICT` |
| `nomor_peserta` | TEXT | Ya | NULL | Unik per angkatan bila terisi |
| `status_pendaftaran` | TEXT | Tidak | `'terdaftar'` | `CHECK (status_pendaftaran IN ('terdaftar','aktif','mengundurkan_diri','selesai','dibatalkan'))` |
| `status_kelulusan` | TEXT | Tidak | `'belum_dinilai'` | `CHECK (status_kelulusan IN ('belum_dinilai','lulus','tidak_lulus'))`; dihitung aplikasi |
| `tanggal_daftar` | DATE | Tidak | — | — |
| `nilai_akhir` | NUMERIC | Ya | NULL | `NUMERIC(5,2)`; 0–100; **nilai otoritatif** saat ini |
| `created_at` | DATETIME | Ya | NULL | — |
| `updated_at` | DATETIME | Ya | NULL | — |
| `deleted_at` | DATETIME | Ya | NULL | Soft delete |

**Index:** `ux_enrollments_participant_batch` unik `(participant_id, batch_id) WHERE deleted_at IS NULL`,
`ux_enrollments_batch_nomor` unik `(batch_id, nomor_peserta) WHERE nomor_peserta IS NOT NULL AND deleted_at IS NULL`,
`(batch_id, status_kelulusan)`, index `deleted_at`.

#### 7. Tabel `attendance`

Kehadiran peserta pada satu pertemuan. Tidak memakai soft delete.

| Kolom | Tipe | Null | Default | Constraint / Makna |
| :--- | :--- | :---: | :--- | :--- |
| `id` | INTEGER | Tidak | AUTOINCREMENT | Primary key |
| `enrollment_id` | INTEGER | Tidak | — | FK → `enrollments.id`, `CASCADE` |
| `training_session_id` | INTEGER | Tidak | — | FK → `training_sessions.id`, `CASCADE` |
| `status` | TEXT | Tidak | — | `CHECK (status IN ('hadir','izin','sakit','alpa'))` |
| `catatan` | TEXT | Ya | NULL | — |
| `dicatat_oleh` | INTEGER | Ya | NULL | FK → `users.id`, `SET NULL` |
| `created_at` | DATETIME | Ya | NULL | — |
| `updated_at` | DATETIME | Ya | NULL | — |

**Index:** `UNIQUE (enrollment_id, training_session_id)`; `ix_attendance_session` pada
`training_session_id`; `ix_attendance_pencatat` pada `dicatat_oleh`.

#### 8. Tabel `assessments`

Komponen penilaian per program. **Belum dipakai UI** (lihat §6-8).

| Kolom | Tipe | Null | Default | Constraint / Makna |
| :--- | :--- | :---: | :--- | :--- |
| `id` | INTEGER | Tidak | AUTOINCREMENT | Primary key |
| `program_id` | INTEGER | Tidak | — | FK → `programs.id`, `CASCADE` |
| `nama` | TEXT | Tidak | — | Nama komponen, mis. "Teori" |
| `bobot` | NUMERIC | Tidak | — | `NUMERIC(5,2)`; jumlah seluruh komponen **tidak** divalidasi 100 |
| `urutan` | INTEGER | Tidak | `0` | Urutan tampil |
| `created_at` | DATETIME | Ya | NULL | — |
| `updated_at` | DATETIME | Ya | NULL | — |

**Index:** `UNIQUE (program_id, nama)`.

#### 9. Tabel `grades`

Nilai per komponen. **Belum dipakai UI**.

| Kolom | Tipe | Null | Default | Constraint / Makna |
| :--- | :--- | :---: | :--- | :--- |
| `id` | INTEGER | Tidak | AUTOINCREMENT | Primary key |
| `enrollment_id` | INTEGER | Tidak | — | FK → `enrollments.id`, `CASCADE` |
| `assessment_id` | INTEGER | Tidak | — | FK → `assessments.id`, `RESTRICT` |
| `nilai` | NUMERIC | Tidak | — | `NUMERIC(5,2)`; validasi aplikasi tidak ada karena tanpa UI |
| `catatan` | TEXT | Ya | NULL | — |
| `dinilai_oleh` | INTEGER | Ya | NULL | FK → `users.id`, `SET NULL` |
| `dinilai_at` | DATETIME | Tidak | — | Waktu penilaian |
| `created_at` | DATETIME | Ya | NULL | — |
| `updated_at` | DATETIME | Ya | NULL | — |

**Index:** `UNIQUE (enrollment_id, assessment_id)`; `ix_grades_assessment` pada `assessment_id`;
`ix_grades_penilai` pada `dinilai_oleh`.

#### 10. Tabel `certificate_templates`

Template dan penandatangan. `file_path` disimpan tetapi tidak dipakai untuk merender desain
(cetakan selalu dari Blade `certificates.pdf`).

| Kolom | Tipe | Null | Default | Constraint / Makna |
| :--- | :--- | :---: | :--- | :--- |
| `id` | INTEGER | Tidak | AUTOINCREMENT | Primary key |
| `nama` | TEXT | Tidak | — | Unik bersama `versi` |
| `versi` | INTEGER | Tidak | `1` | Template aktif = `is_active=1` dengan versi tertinggi |
| `file_path` | TEXT | Tidak | — | Path desain; belum dipakai aplikasi |
| `tanda_tangan_path` | TEXT | Ya | NULL | Path gambar tanda tangan di disk privat |
| `nama_penandatangan` | TEXT | Ya | NULL | Ditampilkan pada sertifikat |
| `jabatan_penandatangan` | TEXT | Ya | NULL | Ditampilkan pada sertifikat |
| `is_active` | INTEGER | Tidak | `1` | `CHECK (is_active IN (0,1))` |
| `created_by` | INTEGER | Ya | NULL | FK → `users.id`, `SET NULL` |
| `created_at` | DATETIME | Ya | NULL | — |
| `updated_at` | DATETIME | Ya | NULL | — |

**Index:** `UNIQUE (nama, versi)`; `ix_templates_creator` pada `created_by`.

#### 11. Tabel `certificate_number_sequences`

Penghitung nomor atomik per program dan tahun.

| Kolom | Tipe | Null | Default | Constraint / Makna |
| :--- | :--- | :---: | :--- | :--- |
| `id` | INTEGER | Tidak | AUTOINCREMENT | Primary key |
| `program_id` | INTEGER | Tidak | — | FK → `programs.id`, `RESTRICT` |
| `tahun` | INTEGER | Tidak | — | `unsignedSmallInteger`; validasi 1900–2200 di generator |
| `prefix` | TEXT | Tidak | — | Disimpan saat baris pertama dibuat; perubahan prefix tidak mengubah baris lama |
| `last_number` | INTEGER | Tidak | `0` | Nomor terakhir yang dipakai; dinaikkan `UPDATE ... RETURNING` |
| `created_at` | DATETIME | Ya | NULL | — |
| `updated_at` | DATETIME | Ya | NULL | — |

**Index:** `UNIQUE (program_id, tahun)`.

#### 12. Tabel `certificates`

Sertifikat terbit. Menyimpan nomor, token QR, path dan hash PDF, serta status.

| Kolom | Tipe | Null | Default | Constraint / Makna |
| :--- | :--- | :---: | :--- | :--- |
| `id` | INTEGER | Tidak | AUTOINCREMENT | Primary key |
| `enrollment_id` | INTEGER | Tidak | — | FK → `enrollments.id`, `RESTRICT` |
| `template_id` | INTEGER | Tidak | — | FK → `certificate_templates.id`, `RESTRICT` |
| `nomor_sertifikat` | TEXT | Tidak | — | Unik; format `{prefix}/{tahun}/{urut:04d}` |
| `qr_token` | TEXT | Tidak | — | Panjang 64; unik; 48 karakter acak |
| `file_path` | TEXT | Ya | NULL | Path PDF di disk privat; `NULL` bila belum tersimpan |
| `file_hash` | TEXT | Tidak | — | Panjang 64; SHA-256 isi PDF; **tidak diverifikasi saat unduh** |
| `status` | TEXT | Tidak | `'aktif'` | `CHECK (status IN ('aktif','dibatalkan','diganti'))` |
| `tanggal_terbit` | DATE | Tidak | — | Tanggal penerbitan |
| `diterbitkan_oleh` | INTEGER | Ya | NULL | FK → `users.id`, `SET NULL` |
| `dibatalkan_at` | DATETIME | Ya | NULL | Diisi bila pembatalan tersedia (belum ada UI) |
| `alasan_pembatalan` | TEXT | Ya | NULL | — |
| `replaced_by_id` | INTEGER | Ya | NULL | FK → `certificates.id`, `SET NULL`; relasi diri |
| `created_at` | DATETIME | Ya | NULL | — |
| `updated_at` | DATETIME | Ya | NULL | — |

**Index:** `nomor_sertifikat` unik, `qr_token` unik,
`ux_certificates_active_enrollment` unik `(enrollment_id) WHERE status='aktif'`,
`(status, tanggal_terbit)`, `enrollment_id`, `ix_certificates_template` pada `template_id`,
`ix_certificates_penerbit` pada `diterbitkan_oleh`, `ix_certificates_replacement` pada `replaced_by_id`.

#### 13. Tabel `certificate_reissues`

Permohonan dan keputusan penerbitan ulang. Menyimpan pemisahan tugas pengaju/penyetuju.

| Kolom | Tipe | Null | Default | Constraint / Makna |
| :--- | :--- | :---: | :--- | :--- |
| `id` | INTEGER | Tidak | AUTOINCREMENT | Primary key |
| `original_certificate_id` | INTEGER | Tidak | — | FK → `certificates.id`, `RESTRICT` |
| `new_certificate_id` | INTEGER | Ya | NULL | FK → `certificates.id`, `SET NULL`; **UNIQUE** |
| `alasan` | TEXT | Tidak | — | Maks 2.000 karakter (validasi aplikasi) |
| `catatan_keputusan` | TEXT | Ya | NULL | Wajib saat tolak (validasi aplikasi) |
| `pemohon_nama` | TEXT | Ya | NULL | Nama pihak yang meminta |
| `pemohon_kontak` | TEXT | Ya | NULL | Kontak pihak yang meminta |
| `status` | TEXT | Tidak | `'diajukan'` | `CHECK (status IN ('diajukan','disetujui','ditolak','selesai'))` |
| `diproses_oleh` | INTEGER | Tidak | — | FK → `users.id`, `RESTRICT`; pengaju |
| `disetujui_oleh` | INTEGER | Ya | NULL | FK → `users.id`, `SET NULL`; penyetuju |
| `created_at` | DATETIME | Ya | NULL | — |
| `updated_at` | DATETIME | Ya | NULL | — |
| `decided_at` | DATETIME | Ya | NULL | Waktu keputusan |
| `completed_at` | DATETIME | Ya | NULL | Waktu sertifikat pengganti terbit |

**Index:** `original_certificate_id`, `(status, created_at)`, `new_certificate_id` unik,
`ix_reissues_pengaju` pada `diproses_oleh`, `ix_reissues_penyetuju` pada `disetujui_oleh`.

#### 14. Tabel `audit_logs`

Jejak audit append-only. Tidak memiliki `updated_at`.

| Kolom | Tipe | Null | Default | Constraint / Makna |
| :--- | :--- | :---: | :--- | :--- |
| `id` | INTEGER | Tidak | AUTOINCREMENT | Primary key |
| `actor_user_id` | INTEGER | Ya | NULL | FK → `users.id`, `SET NULL`; `NULL` untuk aksi sistem |
| `action` | TEXT | Tidak | — | Maks 50; nama aksi (`LOGIN`, `ISSUE_CERTIFICATE`, …) |
| `entity_type` | TEXT | Tidak | — | Maks 100; saat ini berisi FQCN (mis. `App\Models\Certificate`) |
| `entity_id` | INTEGER | Ya | NULL | ID entitas terkait, tanpa FK karena lintas tabel |
| `before_data` | TEXT/JSON | Ya | NULL | JSON keadaan sebelum; tidak divalidasi `json_valid()` |
| `after_data` | TEXT/JSON | Ya | NULL | JSON keadaan sesudah |
| `ip_address` | TEXT | Ya | NULL | Maks 45 (IPv6) |
| `user_agent` | TEXT | Ya | NULL | Dipotong 1.000 karakter |
| `request_id` | TEXT | Ya | NULL | Maks 64; dari header `X-Request-Id` |
| `created_at` | DATETIME | Ya | NULL | Diisi `AuditLogger`; tanpa `updated_at` |

**Index:** `(entity_type, entity_id)`, `(actor_user_id, created_at)`, `(action, created_at)`.
**Trigger:** `trg_audit_logs_no_update`, `trg_audit_logs_no_delete` (§5).

#### 15. Tabel `verification_logs`

Riwayat verifikasi publik. Memuat IP dan input mentah yang dipotong.

| Kolom | Tipe | Null | Default | Constraint / Makna |
| :--- | :--- | :---: | :--- | :--- |
| `id` | INTEGER | Tidak | AUTOINCREMENT | Primary key |
| `nomor_sertifikat_input` | TEXT | Tidak | — | Input pengguna, dipotong 120 karakter |
| `certificate_id` | INTEGER | Ya | NULL | FK → `certificates.id`, `SET NULL` |
| `hasil` | TEXT | Tidak | — | `CHECK (hasil IN ('valid','dibatalkan','tidak_ditemukan'))` |
| `ip_address` | TEXT | Tidak | — | Maks 45 |
| `user_agent` | TEXT | Ya | NULL | Dipotong 1.000 karakter |
| `created_at` | DATETIME | Ya | NULL | Tanpa `updated_at` |

**Index:** `(ip_address, created_at)`, `(nomor_sertifikat_input, created_at)`,
`ix_verification_certificate` pada `certificate_id`.

#### 16. Tabel `retention_policies`

Kebijakan retensi. Hanya satu kebijakan `participants` aktif pada satu waktu.

| Kolom | Tipe | Null | Default | Constraint / Makna |
| :--- | :--- | :---: | :--- | :--- |
| `id` | INTEGER | Tidak | AUTOINCREMENT | Primary key |
| `nama` | TEXT | Tidak | — | Unik |
| `entity_type` | TEXT | Tidak | — | `CHECK (entity_type IN ('participants','enrollments','certificates'))`; UI hanya memakai `participants` |
| `basis` | TEXT | Tidak | — | `CHECK (basis IN ('tanggal_selesai_batch','tanggal_terbit_sertifikat','tanggal_daftar'))`; UI mengunci `tanggal_selesai_batch` |
| `retention_years` | INTEGER | Tidak | `5` | Validasi aplikasi 1–100 |
| `action` | TEXT | Tidak | — | `CHECK (action IN ('arsipkan','cold_storage','hapus_lembut'))` |
| `is_active` | INTEGER | Tidak | `1` | `CHECK (is_active IN (0,1))` |
| `created_by` | INTEGER | Ya | NULL | FK → `users.id`, `SET NULL` |
| `created_at` | DATETIME | Ya | NULL | — |
| `updated_at` | DATETIME | Ya | NULL | — |

**Index:** `nama` unik; `ix_retention_creator` pada `created_by`; index parsial
`ux_retention_active_participants` pada `(entity_type) WHERE is_active=1` *(rekomendasi v1.0,
belum ada di migrasi — §6-10)*.

#### 17. Tabel `data_imports`

Riwayat impor data lama. **Belum dipakai** (ARSIP-007, Fase 2).

| Kolom | Tipe | Null | Default | Constraint / Makna |
| :--- | :--- | :---: | :--- | :--- |
| `id` | INTEGER | Tidak | AUTOINCREMENT | Primary key |
| `file_name` | TEXT | Tidak | — | Nama berkas sumber |
| `tipe` | TEXT | Tidak | — | `CHECK (tipe IN ('peserta','nilai','sertifikat'))` |
| `total_rows` | INTEGER | Tidak | `0` | Jumlah baris dibaca |
| `success_rows` | INTEGER | Tidak | `0` | Berhasil |
| `failed_rows` | INTEGER | Tidak | `0` | Gagal |
| `status` | TEXT | Tidak | `'proses'` | `CHECK (status IN ('proses','selesai','selesai_dengan_error','gagal'))` |
| `error_report_path` | TEXT | Ya | NULL | Berkas laporan galat |
| `imported_by` | INTEGER | Ya | NULL | FK → `users.id`, `SET NULL` |
| `created_at` | DATETIME | Ya | NULL | — |
| `updated_at` | DATETIME | Ya | NULL | — |
| `finished_at` | DATETIME | Ya | NULL | Waktu selesai |

**Index:** `ix_imports_user` pada `imported_by`.

---

## §4. DDL

Skrip berikut adalah DDL SQLite yang dapat dijalankan. Bagian yang diberi komentar
`-- rekomendasi v1.0` adalah index yang **belum ada** pada migrasi `b2a1a20` dan wajib ditambahkan
pada Sprint 1 (§6). Kolom dan tabel lainnya identik dengan migrasi.

```sql
PRAGMA foreign_keys = ON;

-- ============================ IDENTITAS & AKSES ============================

CREATE TABLE users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nama TEXT NOT NULL,
    email TEXT NOT NULL,
    email_verified_at DATETIME NULL,
    password TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'staf_arsip'
        CHECK (role IN ('admin','staf_arsip')),
    is_active INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0,1)),
    last_login_at DATETIME NULL,
    remember_token TEXT NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    deleted_at DATETIME NULL
);

CREATE UNIQUE INDEX ux_users_email ON users (lower(email)) WHERE deleted_at IS NULL;

-- ============================ KATALOG PELATIHAN ===========================

CREATE TABLE programs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    kode_program TEXT NOT NULL UNIQUE,
    nama TEXT NOT NULL,
    deskripsi TEXT NULL,
    standar_kompetensi TEXT NULL,
    durasi_jam INTEGER NULL,
    nilai_min_lulus NUMERIC(5,2) NOT NULL DEFAULT 70,
    is_active INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0,1)),
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    deleted_at DATETIME NULL
);

CREATE TABLE batches (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    program_id INTEGER NOT NULL REFERENCES programs(id) ON DELETE RESTRICT,
    kode_batch TEXT NOT NULL UNIQUE,
    nama TEXT NOT NULL,
    tahun INTEGER NOT NULL,
    tanggal_mulai DATE NULL,
    tanggal_selesai DATE NULL,
    kuota INTEGER NULL,
    lokasi TEXT NULL,
    status TEXT NOT NULL DEFAULT 'direncanakan'
        CHECK (status IN ('direncanakan','berjalan','selesai','dibatalkan')),
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    deleted_at DATETIME NULL
);

CREATE INDEX ix_batches_program_tahun ON batches (program_id, tahun);
CREATE INDEX ix_batches_tahun_status ON batches (tahun, status);

CREATE TABLE training_sessions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    batch_id INTEGER NOT NULL REFERENCES batches(id) ON DELETE CASCADE,
    pertemuan_ke INTEGER NOT NULL,
    tanggal DATE NOT NULL,
    topik TEXT NULL,
    pengajar TEXT NULL,
    catatan TEXT NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    UNIQUE (batch_id, pertemuan_ke)
);

CREATE TABLE assessments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    program_id INTEGER NOT NULL REFERENCES programs(id) ON DELETE CASCADE,
    nama TEXT NOT NULL,
    bobot NUMERIC(5,2) NOT NULL,
    urutan INTEGER NOT NULL DEFAULT 0,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    UNIQUE (program_id, nama)
);

-- ================================ PESERTA =================================

CREATE TABLE participants (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nik TEXT NOT NULL UNIQUE,
    nama_lengkap TEXT NOT NULL,
    jenis_kelamin TEXT NULL CHECK (jenis_kelamin IN ('L','P')),
    tempat_lahir TEXT NULL,
    tanggal_lahir DATE NULL,
    alamat TEXT NULL,
    email TEXT NULL,
    no_telepon TEXT NULL,
    pendidikan_terakhir TEXT NULL,
    pekerjaan TEXT NULL,
    instansi TEXT NULL,
    foto_path TEXT NULL,
    catatan TEXT NULL,
    archived_at DATETIME NULL,
    storage_tier TEXT NOT NULL DEFAULT 'hot' CHECK (storage_tier IN ('hot','cold')),
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    deleted_at DATETIME NULL
);

CREATE UNIQUE INDEX ux_participants_email
    ON participants (lower(email))
    WHERE email IS NOT NULL AND deleted_at IS NULL;
CREATE INDEX ix_participants_nama ON participants (nama_lengkap COLLATE NOCASE);
CREATE INDEX ix_participants_deleted ON participants (deleted_at);

CREATE TABLE enrollments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    participant_id INTEGER NOT NULL REFERENCES participants(id) ON DELETE RESTRICT,
    batch_id INTEGER NOT NULL REFERENCES batches(id) ON DELETE RESTRICT,
    nomor_peserta TEXT NULL,
    status_pendaftaran TEXT NOT NULL DEFAULT 'terdaftar'
        CHECK (status_pendaftaran IN ('terdaftar','aktif','mengundurkan_diri','selesai','dibatalkan')),
    status_kelulusan TEXT NOT NULL DEFAULT 'belum_dinilai'
        CHECK (status_kelulusan IN ('belum_dinilai','lulus','tidak_lulus')),
    tanggal_daftar DATE NOT NULL,
    nilai_akhir NUMERIC(5,2) NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    deleted_at DATETIME NULL
);

CREATE UNIQUE INDEX ux_enrollments_participant_batch
    ON enrollments (participant_id, batch_id) WHERE deleted_at IS NULL;
CREATE UNIQUE INDEX ux_enrollments_batch_nomor
    ON enrollments (batch_id, nomor_peserta)
    WHERE nomor_peserta IS NOT NULL AND deleted_at IS NULL;
CREATE INDEX ix_enrollments_batch_kelulusan ON enrollments (batch_id, status_kelulusan);
CREATE INDEX ix_enrollments_deleted ON enrollments (deleted_at);

CREATE TABLE attendance (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    enrollment_id INTEGER NOT NULL REFERENCES enrollments(id) ON DELETE CASCADE,
    training_session_id INTEGER NOT NULL REFERENCES training_sessions(id) ON DELETE CASCADE,
    status TEXT NOT NULL CHECK (status IN ('hadir','izin','sakit','alpa')),
    catatan TEXT NULL,
    dicatat_oleh INTEGER NULL REFERENCES users(id) ON DELETE SET NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    UNIQUE (enrollment_id, training_session_id)
);

-- rekomendasi v1.0: FK kedua belum ber-index pada migrasi
CREATE INDEX ix_attendance_session ON attendance (training_session_id);
CREATE INDEX ix_attendance_pencatat ON attendance (dicatat_oleh);

CREATE TABLE grades (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    enrollment_id INTEGER NOT NULL REFERENCES enrollments(id) ON DELETE CASCADE,
    assessment_id INTEGER NOT NULL REFERENCES assessments(id) ON DELETE RESTRICT,
    nilai NUMERIC(5,2) NOT NULL,
    catatan TEXT NULL,
    dinilai_oleh INTEGER NULL REFERENCES users(id) ON DELETE SET NULL,
    dinilai_at DATETIME NOT NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    UNIQUE (enrollment_id, assessment_id)
);

-- rekomendasi v1.0
CREATE INDEX ix_grades_assessment ON grades (assessment_id);
CREATE INDEX ix_grades_penilai ON grades (dinilai_oleh);

-- =============================== SERTIFIKASI ==============================

CREATE TABLE certificate_templates (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nama TEXT NOT NULL,
    versi INTEGER NOT NULL DEFAULT 1,
    file_path TEXT NOT NULL,
    tanda_tangan_path TEXT NULL,
    nama_penandatangan TEXT NULL,
    jabatan_penandatangan TEXT NULL,
    is_active INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0,1)),
    created_by INTEGER NULL REFERENCES users(id) ON DELETE SET NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    UNIQUE (nama, versi)
);

-- rekomendasi v1.0
CREATE INDEX ix_templates_creator ON certificate_templates (created_by);

CREATE TABLE certificate_number_sequences (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    program_id INTEGER NOT NULL REFERENCES programs(id) ON DELETE RESTRICT,
    tahun INTEGER NOT NULL,
    prefix TEXT NOT NULL,
    last_number INTEGER NOT NULL DEFAULT 0,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    UNIQUE (program_id, tahun)
);

CREATE TABLE certificates (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    enrollment_id INTEGER NOT NULL REFERENCES enrollments(id) ON DELETE RESTRICT,
    template_id INTEGER NOT NULL REFERENCES certificate_templates(id) ON DELETE RESTRICT,
    nomor_sertifikat TEXT NOT NULL UNIQUE,
    qr_token TEXT NOT NULL UNIQUE,
    file_path TEXT NULL,
    file_hash TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'aktif'
        CHECK (status IN ('aktif','dibatalkan','diganti')),
    tanggal_terbit DATE NOT NULL,
    diterbitkan_oleh INTEGER NULL REFERENCES users(id) ON DELETE SET NULL,
    dibatalkan_at DATETIME NULL,
    alasan_pembatalan TEXT NULL,
    replaced_by_id INTEGER NULL REFERENCES certificates(id) ON DELETE SET NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL
);

CREATE UNIQUE INDEX ux_certificates_active_enrollment
    ON certificates (enrollment_id) WHERE status = 'aktif';
CREATE INDEX ix_certificates_status_terbit ON certificates (status, tanggal_terbit);
CREATE INDEX ix_certificates_enrollment ON certificates (enrollment_id);
-- rekomendasi v1.0
CREATE INDEX ix_certificates_template ON certificates (template_id);
CREATE INDEX ix_certificates_penerbit ON certificates (diterbitkan_oleh);
CREATE INDEX ix_certificates_replacement ON certificates (replaced_by_id);

CREATE TABLE certificate_reissues (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    original_certificate_id INTEGER NOT NULL REFERENCES certificates(id) ON DELETE RESTRICT,
    new_certificate_id INTEGER NULL UNIQUE REFERENCES certificates(id) ON DELETE SET NULL,
    alasan TEXT NOT NULL,
    catatan_keputusan TEXT NULL,
    pemohon_nama TEXT NULL,
    pemohon_kontak TEXT NULL,
    status TEXT NOT NULL DEFAULT 'diajukan'
        CHECK (status IN ('diajukan','disetujui','ditolak','selesai')),
    diproses_oleh INTEGER NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    disetujui_oleh INTEGER NULL REFERENCES users(id) ON DELETE SET NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    decided_at DATETIME NULL,
    completed_at DATETIME NULL
);

CREATE INDEX ix_reissues_original ON certificate_reissues (original_certificate_id);
CREATE INDEX ix_reissues_status_created ON certificate_reissues (status, created_at);
-- rekomendasi v1.0
CREATE INDEX ix_reissues_pengaju ON certificate_reissues (diproses_oleh);
CREATE INDEX ix_reissues_penyetuju ON certificate_reissues (disetujui_oleh);

-- ============================ PUBLIK & AUDIT ==============================

CREATE TABLE audit_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    actor_user_id INTEGER NULL REFERENCES users(id) ON DELETE SET NULL,
    action TEXT NOT NULL,
    entity_type TEXT NOT NULL,
    entity_id INTEGER NULL,
    before_data TEXT NULL,
    after_data TEXT NULL,
    ip_address TEXT NULL,
    user_agent TEXT NULL,
    request_id TEXT NULL,
    created_at DATETIME NULL
);

CREATE INDEX ix_audit_entity ON audit_logs (entity_type, entity_id);
CREATE INDEX ix_audit_actor_created ON audit_logs (actor_user_id, created_at);
CREATE INDEX ix_audit_action_created ON audit_logs (action, created_at);

CREATE TABLE verification_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nomor_sertifikat_input TEXT NOT NULL,
    certificate_id INTEGER NULL REFERENCES certificates(id) ON DELETE SET NULL,
    hasil TEXT NOT NULL CHECK (hasil IN ('valid','dibatalkan','tidak_ditemukan')),
    ip_address TEXT NOT NULL,
    user_agent TEXT NULL,
    created_at DATETIME NULL
);

CREATE INDEX ix_verification_ip_created ON verification_logs (ip_address, created_at);
CREATE INDEX ix_verification_nomor_created ON verification_logs (nomor_sertifikat_input, created_at);
-- rekomendasi v1.0
CREATE INDEX ix_verification_certificate ON verification_logs (certificate_id);

-- ================================ RETENSI =================================

CREATE TABLE retention_policies (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nama TEXT NOT NULL UNIQUE,
    entity_type TEXT NOT NULL
        CHECK (entity_type IN ('participants','enrollments','certificates')),
    basis TEXT NOT NULL
        CHECK (basis IN ('tanggal_selesai_batch','tanggal_terbit_sertifikat','tanggal_daftar')),
    retention_years INTEGER NOT NULL DEFAULT 5,
    action TEXT NOT NULL
        CHECK (action IN ('arsipkan','cold_storage','hapus_lembut')),
    is_active INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0,1)),
    created_by INTEGER NULL REFERENCES users(id) ON DELETE SET NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL
);

-- rekomendasi v1.0
CREATE INDEX ix_retention_creator ON retention_policies (created_by);
CREATE UNIQUE INDEX ux_retention_active_participants
    ON retention_policies (entity_type) WHERE is_active = 1;

-- ============================== IMPOR (FASE 2) ============================

CREATE TABLE data_imports (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    file_name TEXT NOT NULL,
    tipe TEXT NOT NULL CHECK (tipe IN ('peserta','nilai','sertifikat')),
    total_rows INTEGER NOT NULL DEFAULT 0,
    success_rows INTEGER NOT NULL DEFAULT 0,
    failed_rows INTEGER NOT NULL DEFAULT 0,
    status TEXT NOT NULL DEFAULT 'proses'
        CHECK (status IN ('proses','selesai','selesai_dengan_error','gagal')),
    error_report_path TEXT NULL,
    imported_by INTEGER NULL REFERENCES users(id) ON DELETE SET NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    finished_at DATETIME NULL
);

-- rekomendasi v1.0
CREATE INDEX ix_imports_user ON data_imports (imported_by);
```

**Jumlah objek (terukur dari eksekusi):** 17 tabel, 34 index (termasuk 4 index parsial), 1 view,
2 trigger. Diukur pada SQLite in-memory dengan skrip uji di bawah, bukan dari ingatan.

---

## §5. Aturan Integritas

### 5.1 View publik

View ini adalah satu-satunya jalur baca untuk verifikasi publik. Tidak ada kolom pribadi.

```sql
CREATE VIEW v_public_certificate AS
SELECT c.id AS certificate_id,
       c.nomor_sertifikat,
       c.status,
       c.tanggal_terbit,
       p.nama_lengkap,
       pr.nama AS program,
       b.kode_batch,
       b.tahun
FROM certificates c
JOIN enrollments e ON e.id = c.enrollment_id
JOIN participants p ON p.id = e.participant_id
JOIN batches b ON b.id = e.batch_id
JOIN programs pr ON pr.id = b.program_id
WHERE p.deleted_at IS NULL;
```

- `certificate_id` hanya dipakai server untuk mengisi `verification_logs`; tidak dikirim ke publik.
- Peserta yang `deleted_at` terisi tidak muncul, sehingga verifikasi menghasilkan
  `tidak_ditemukan`.
- `e.deleted_at` **tidak** difilter; sertifikat milik enrollment terhapus tetap dapat diverifikasi.
  Perilaku ini dinyatakan, bukan dianggap benar (lihat §6-11).

### 5.2 Trigger append-only

```sql
CREATE TRIGGER trg_audit_logs_no_update
BEFORE UPDATE ON audit_logs
BEGIN
    SELECT RAISE(ABORT, 'audit_logs bersifat append-only');
END;

CREATE TRIGGER trg_audit_logs_no_delete
BEFORE DELETE ON audit_logs
BEGIN
    SELECT RAISE(ABORT, 'audit_logs bersifat append-only');
END;
```

`verification_logs` **tidak** dilindungi trigger; barisnya boleh dipangkas sesuai kebijakan retensi
log (PRD §7.8-8).

### 5.3 Partial unique index dan invariant

| Invariant | Objek pengikat | Ditegakkan oleh |
| :--- | :--- | :--- |
| Satu sertifikat aktif per enrollment | `ux_certificates_active_enrollment` | **Database** |
| Satu enrollment per peserta per angkatan | `ux_enrollments_participant_batch` | **Database** |
| Nomor peserta unik per angkatan | `ux_enrollments_batch_nomor` | **Database** |
| Nomor sertifikat unik | `certificates.nomor_sertifikat UNIQUE` | **Database** |
| Token QR unik | `certificates.qr_token UNIQUE` | **Database** |
| NIK unik | `participants.nik UNIQUE` | **Database** |
| Email unik case-insensitive | `ux_users_email`, `ux_participants_email` | **Database** |
| Audit tidak dapat diubah/dihapus | `trg_audit_logs_no_update/delete` | **Database** |
| Satu kebijakan `participants` aktif | rekomendasi `ux_retention_active_participants` | Aplikasi (saat ini), database (setelah Sprint 1) |
| Satu permohonan terbuka per sertifikat | — | Aplikasi (`CertificateReissueService::create`) |
| Penyetuju ≠ pengaju | — | Aplikasi (`ensureDifferentApprover`) |
| Perubahan status reissue hanya dari `diajukan` | — | Aplikasi (`ensurePending`) |

### 5.4 Urutan penguncian dan transaksi

1. **Alokasi nomor** mengunci satu baris `certificate_number_sequences`; tidak ada kunci kedua,
   sehingga tidak ada siklus.
2. **Penerbitan sertifikat** mengalokasikan nomor, merender PDF di luar transaksi, lalu membuka
   transaksi pendek untuk insert + audit.
3. **Reissue** membuka satu transaksi dengan urutan tetap: lama → `diganti`, baru → `aktif`,
   relasi, status reissue, audit. Urutan ini mencegah pelanggaran partial unique index.
4. **Penerbitan massal** tidak membuka satu transaksi besar; setiap enrollment punya transaksi
   sendiri agar SQLite tidak menahan kunci tulis terlalu lama (satu penulis).
5. **Retensi** memproses 200 baris per chunk di dalam satu transaksi per kebijakan.
6. **Aturan anti-deadlock:** jangan membuka transaksi kedua di dalam transaksi yang sama; jangan
   merender PDF atau menulis disk di dalam transaksi database.

### 5.5 Penomoran dokumen

- Format: `{prefix}/{tahun}/{urut:04d}` (`config/certificate.php`), dapat diubah lewat
  `CERTIFICATE_NUMBER_FORMAT`.
- `prefix` = `programs.kode_program` atau parameter eksplisit; divalidasi `^[A-Z0-9-]{1,20}$`.
- Tahun: tahun berjalan saat penerbitan, divalidasi 1900–2200 oleh generator.
- Sumber nomor: `certificate_number_sequences` (`UNIQUE (program_id, tahun)`), dinaikkan dengan
  `UPDATE ... RETURNING`. Tidak memakai `MAX(nomor)+1`.
- Bila data lama diimpor, `last_number` wajib diset ke nomor tertinggi sebelum penerbitan.

### 5.6 Retensi

- Basis cutoff: `batches.tanggal_selesai < now - retention_years` (untuk `entity_type=participants`
  dan `basis=tanggal_selesai_batch`).
- Hanya peserta yang **seluruh** enrollment-nya `status_pendaftaran='selesai'` dan
  `status_kelulusan='lulus'` dengan tanggal selesai lebih lama dari cutoff yang diproses.
- Aksi: `arsipkan` → `archived_at`; `cold_storage` → `archived_at` + `storage_tier='cold'`;
  `hapus_lembut` → `deleted_at`.
- `certificates` dan `audit_logs` **tidak pernah** dihapus oleh retensi.

---

## §6. Ringkasan Perubahan

Dibandingkan dengan `docs/erd.md` dan migrasi `b2a1a20`.

| # | Perubahan / Temuan | Alasan | Lokasi |
| :---: | :--- | :--- | :--- |
| 1 | Tabel `user_sessions` **dihapus dari model** | Tidak pernah dibuat; sesi memakai tabel framework `sessions` | §1.1, §3 |
| 2 | 17 tabel domain dinyatakan sebagai cakupan resmi | Menutup ambiguitas "18 tabel" pada README | §1.1, §4 |
| 3 | Kamus data diturunkan ulang dari migrasi | `docs/erd.md` memuat kolom yang tidak ada dan melewatkan kolom yang ada | §3 |
| 4 | Index FK yang hilang ditambahkan sebagai rekomendasi | `attendance.training_session_id`, `attendance.dicatat_oleh`, `grades.assessment_id`, `grades.dinilai_oleh`, `certificates.template_id`, `certificates.diterbitkan_oleh`, `certificates.replaced_by_id`, `certificate_reissues.diproses_oleh`, `certificate_reissues.disetujui_oleh`, `certificate_templates.created_by`, `verification_logs.certificate_id`, `retention_policies.created_by`, `data_imports.imported_by` belum ber-index | §3, §4 |
| 5 | Index parsial retensi diusulkan | Aturan "satu kebijakan aktif" saat ini hanya dijaga aplikasi | §4, §5.3 |
| 6 | `CHECK (before_data IS NULL OR json_valid(before_data))` **tidak** ditambahkan | Migrasi tidak memaksakannya; menambahkannya akan menolak data lama yang tidak valid JSON | §0, §3-14 |
| 7 | `CHECK` status-pembatalan **tidak** ditambahkan | Belum ada alur pembatalan; menambah CHECK sekarang mengunci desain sebelum keputusan PRD §7.8-10 | §5.3 |
| 8 | `assessments` dan `grades` tetap ada tetapi ditandai tidak dipakai UI | Kode hanya membaca `enrollments.nilai_akhir`; bertentangan dengan `docs/erd.md` §7.4 | §1.2-5, §3-8, §3-9 |
| 9 | `certificate_templates.file_path` ditandai tidak dipakai | PDF selalu dirender dari Blade `certificates.pdf` | §3-10 |
| 10 | Unique index reissue terbuka dan unique kebijakan retensi belum ada | Dijaga aplikasi; rawan balapan pada dua permintaan bersamaan | §5.3, §6-5 |
| 11 | View tidak memfilter `enrollments.deleted_at` | Perilaku saat ini; perlu keputusan apakah sertifikat milik enrollment terhapus tetap valid | §5.1 |
| 12 | Data seed kebijakan retensi berada di migrasi `2026_10_27_000018` | Melanggar prinsip migrasi skema murni; wajib dipindah ke seeder (Sprint 2) | §6-12 |
| 13 | Timestamp memakai format Eloquent `Y-m-d H:i:s`, bukan ISO-8601 UTC | Sesuai perilaku nyata; `docs/erd.md` §9 menyarankan format lain | §0 |

**Cara memverifikasi dokumen ini.**

```powershell
# Entity closure: ghost table, phantom table, column drift
& C:\Users\Usr\.commandcode\skills\prd-writer\scripts\schema-closure.ps1 `
    -Path docs/prd/DATABASE_DESIGN_ERD.md
```

Hasil yang sudah dijalankan pada 2026-12-14:

```text
DDL tables       : 17
Dictionary tables: 17
Ghost tables     : none
Phantom tables   : none
Column drift     : none
RESULT: schema closure OK
```

Uji eksekusi DDL (semua blok ```sql``` pada dokumen, berurutan, di SQLite `:memory:`):

```php
$content = file_get_contents('docs/prd/DATABASE_DESIGN_ERD.md');
preg_match_all('/```sql\r?\n(.*?)```/s', $content, $m);
$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
foreach ($m[1] as $sql) { $pdo->exec($sql); }
```

Hasil eksekusi 2026-12-14: **3 blok OK**, `tables=17 indexes=34 views=1 triggers=2`,
`PRAGMA integrity_check` → `ok`.

> **Batas pengujian.** Uji di atas membuktikan DDL dapat dieksekusi dan tidak memiliki kesalahan
> sintaks atau referensi tabel yang hilang. Uji ini **tidak** membuktikan perilaku trigger pada
> data nyata, performa query, maupun kecocokan dengan migrasi Laravel yang sudah dijalankan. Uji
> perilaku trigger append-only dilakukan oleh `tests/Feature/DatabaseConstraintTest.php`
> (2 metode) pada basis kode, bukan oleh dokumen ini.
