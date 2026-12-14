# Rencana Implementasi Materi Kearsipan — Tahap 1 s.d. 9

| Metadata | Keterangan |
| :--- | :--- |
| **Dokumen** | Rencana Implementasi bertahap |
| **Basis** | `docs/analisis-materi-5-8.md` (pemetaan materi), `docs/prd/PRD_e-ARSIP.md` v1.1 |
| **Pemilik pekerjaan** | Hans (Helgi Nur Allamsyah) & Salman Alfaridzi |
| **Versi** | 1.1 |
| **Status** | **Superseded untuk lingkup tugas** — dipertahankan sebagai backlog pengembangan. Rencana yang sesuai tugas: [`rencana-implementasi-tugas.md`](rencana-implementasi-tugas.md) |
| **Tanggal** | 2026-12-14 |
| **Changelog v1.1** | Audit `audit-kesesuaian-tugas.md` menemukan dokumen tugas hanya memuat FR-01..FR-06. Seluruh 9 tahap di bawah dinyatakan **di luar lingkup tugas** dan tidak boleh dijadikan pekerjaan penilaian. Tidak ada isi tahap yang dihapus; statusnya diturunkan menjadi backlog. |
| **Changelog v1.0** | Terbit awal: 9 tahap, 59 tugas, 164 poin |
| **Bobot** | Angka 1–8 adalah **bobot relatif**, bukan hari/minggu. Dipakai hanya untuk menyeimbangkan beban |

**Cara membaca.** Satu tahap = satu branch = satu PR. Setiap tahap punya tujuan, perubahan data,
daftar tugas per orang, kriteria terima, dan bukti demo. Jangan mulai tahap berikutnya sebelum
kriteria terima tahap sebelumnya lulus.

**Yang berubah pada updatean ini.** Dokumen ini menetapkan **9 tahap**, **59 tugas**, **164 poin
bobot**, dengan pembagian **Hans 86 poin** dan **Salman 78 poin**. Selisih 8 poin disengaja: Hans
memegang migrasi dan workflow inti yang tidak bisa dipecah tanpa konflik. Belum ada perubahan kode;
semua fitur di bawah masih berupa rencana yang siap dijadikan tiket.

---

## 0.1 Koreksi Lingkup (v1.1)

> **Jangan gunakan dokumen ini sebagai daftar pekerjaan tugas.** Dokumen tugas hanya menilai
> **FR-01 sampai FR-06**. Seluruh tahap di bawah berada di luar lingkup penilaian.

| Tahap | Isi | Status terhadap tugas |
| :---: | :--- | :--- |
| 1 | Klasifikasi & JRA | Di luar lingkup |
| 2 | Deklarasi & kunci arsip | Di luar lingkup |
| 3 | Akses berlapis & secure viewer | Di luar lingkup |
| 4 | Monitoring & dashboard AP/AK | Di luar lingkup |
| 5 | Versi dokumen & check-in/out | Di luar lingkup |
| 6 | Penyimpanan fisik & pinjam | Di luar lingkup |
| 7 | Penyusutan & berita acara | Di luar lingkup |
| 8 | Availability & PDP | Di luar lingkup |
| 9 | OCR & full-text | Di luar lingkup |

**Yang dikerjakan untuk tugas** ada di [`rencana-implementasi-tugas.md`](rencana-implementasi-tugas.md):
bukti FR-01/03/05/06, perbaikan FR-04, keputusan FR-02, dan UAT. Total 11 poin, bukan 164.

Dokumen audit lengkap: [`audit-kesesuaian-tugas.md`](audit-kesesuaian-tugas.md).

---

## 0. Ringkasan Tahapan

| Tahap | Tema | Fitur utama | Bobot | Hasil yang bisa didemokan |
| :---: | :--- | :--- | :---: | :--- |
| 1 | Klasifikasi & JRA | `archive_classifications`, CRUD admin, seed JRA e-ARSIP | 18 | Admin bisa membuat pohon klasifikasi dan menetapkan retensi |
| 2 | Deklarasi & kunci arsip | `status_siklus`, `is_locked`, backfill, guard mutasi | 16 | Sertifikat terbit otomatis menjadi `ACTIVE_RECORD` terkunci |
| 3 | Akses berlapis & secure viewer | `users.access_level`, policy, watermark, audit akses | 19 | Staf biasa ditolak membuka arsip Rahasia dan percobaannya tercatat |
| 4 | Monitoring & dashboard AP/AK | status jatuh tempo 0–3, kartu AP/AK, early warning | 16 | Dashboard menampilkan alert AP <5% dan AK >3% |
| 5 | Versi dokumen & check-in/out | `record_versions`, panel riwayat, penguncian edit | 16 | Sertifikat punya v1.0, v2.0 tanpa menimpa berkas lama |
| 6 | Penyimpanan fisik & pinjam | `virtual_folders`, `record_loans`, out-guide | 19 | Bon pinjam digital + penanda "sedang dipinjam" |
| 7 | Penyusutan & berita acara | `disposition_requests`, `berita_acara`, DPA | 26 | Usul musnah → BA → arsip baru boleh dimusnahkan |
| 8 | Availability & PDP | backup 3-2-1, hash audit, 2FA, retensi log | 18 | Uji restore terdokumentasi + 2FA admin |
| 9 | OCR & full-text (opsional) | `ocr_text`, FTS5, pencarian isi PDF | 16 | Cari frasa di dalam PDF dan hasil < 3 detik |
| | **Total** | | **164** | |

---

## 1. Prinsip Kerja

1. **Perluas, jangan tulis ulang.** Semua tabel baru bersifat tambahan. Tabel `certificates`,
   `participants`, dan `users` hanya ditambah kolom nullable agar data lama tidak rusak.
2. **Kompatibel ke belakang.** Verifikasi publik, unduhan, dan reissue harus tetap berjalan di
   setiap tahap. Test lama tidak boleh diubah kecuali ada keputusan bisnis.
3. **Satu tahap satu PR.** Branch: `feat/tahap-1-klasifikasi`, `feat/tahap-2-kunci-arsip`, dst.
   Commit mengikuti Conventional Commits (`feat(klasifikasi): ...`).
4. **Data lama tidak hilang.** Setiap kolom baru punya default atau backfill command.
5. **Keputusan tertulis.** Setiap tahap yang mengubah perilaku wajib memperbarui
   `docs/prd/PRD_e-ARSIP.md` dan `docs/prd/DATABASE_DESIGN_ERD.md`.
6. **Tidak ada klaim tanpa bukti.** Selesai berarti lint, test, build, dan migrasi segar lulus.

### Definition of Done (berlaku semua tahap)

- [ ] Migration + model + enum + factory (bila relevan).
- [ ] Validasi di FormRequest/controller, bukan hanya di blade.
- [ ] Otorisasi eksplisit (middleware/policy), bukan penyembunyian menu.
- [ ] Audit untuk setiap mutasi dan akses sensitif.
- [ ] Test fitur minimal: jalur bahagia, penolakan, dan validasi.
- [ ] `composer lint:check` hijau, `php artisan test` hijau, `npm run build` hijau.
- [ ] `php artisan migrate:fresh --seed` berhasil di database kosong.
- [ ] Dokumentasi diperbarui (PRD/ERD/README bila perlu).

---

## 2. Peta Ketergantungan

```mermaid
flowchart LR
    T1[Tahap 1<br/>Klasifikasi & JRA] --> T2[Tahap 2<br/>Deklarasi & kunci]
    T1 --> T4[Tahap 4<br/>Monitoring AP/AK]
    T2 --> T3[Tahap 3<br/>Akses & viewer]
    T2 --> T5[Tahap 5<br/>Versi dokumen]
    T3 --> T6[Tahap 6<br/>Pinjam & out-guide]
    T4 --> T7[Tahap 7<br/>Penyusutan & BA]
    T5 --> T7
    T6 --> T7
    T3 --> T8[Tahap 8<br/>Availability & PDP]
    T7 --> T8
    T5 --> T9[Tahap 9<br/>OCR & FTS]
    T8 --> T9
```

**Aturan:** tahap 7 tidak boleh dimulai sebelum tahap 5 dan 6 selesai. Tahap 9 tidak boleh dimulai
sebelum tahap 8, karena OCR menambah beban penyimpanan dan harus mengikuti kebijakan retensi.

---

## 3. Rincian per Tahap

---

### Tahap 1 — Klasifikasi & JRA

**Tujuan.** Memberi setiap arsip dasar hukum: kode klasifikasi, masa retensi aktif/inaktif, dan
nasib akhir. Ini fondasi seluruh tahap lain.

**Fitur terkait:** `F6-KLS-01`, `F7-JRA-01`, `F7-APR-01` (lihat `analisis-materi-5-8.md`).

**Perubahan data.**

Tabel baru `archive_classifications`:

| Kolom | Tipe | Null | Keterangan |
| :--- | :--- | :---: | :--- |
| `id` | INTEGER | Tidak | PK |
| `parent_id` | INTEGER | Ya | FK ke `archive_classifications.id`; level 1 = null |
| `kode` | TEXT | Tidak | Unik, mis. `OP.01.01`, `HK.01.01` |
| `nama` | TEXT | Tidak | Nama jenis arsip |
| `level` | INTEGER | Tidak | 1, 2, atau 3; divalidasi konsisten dengan `parent_id` |
| `retention_active_years` | INTEGER | Tidak | Masa aktif (tahun) |
| `retention_inactive_years` | INTEGER | Ya | Masa inaktif (tahun); null untuk permanen |
| `final_disposition` | TEXT | Tidak | `MUSNAH`, `PERMANEN`, `DINILAI_KEMBALI` |
| `access_level` | TEXT | Tidak | `BIASA`, `TERBATAS`, `RAHASIA`, `SANGAT_RAHASIA` |
| `is_vital` | INTEGER | Tidak | 0/1; arsip vital |
| `is_active` | INTEGER | Tidak | 0/1 |
| `created_by` | INTEGER | Ya | FK `users.id` |
| `created_at`, `updated_at`, `deleted_at` | DATETIME | Ya | Standar |

Perubahan pada `certificates`:

| Kolom | Tipe | Null | Keterangan |
| :--- | :--- | :---: | :--- |
| `classification_id` | INTEGER | Ya | FK `archive_classifications.id`, `RESTRICT` |

**Seed JRA e-ARSIP** (contoh yang harus dibuat):

| Kode | Jenis arsip | Aktif | Inaktif | Nasib akhir | Akses |
| :--- | :--- | :---: | :---: | :--- | :--- |
| `SRT.01` | Sertifikat pelatihan | 5 | 10 | PERMANEN | BIASA |
| `SRT.02` | Daftar hadir & nilai peserta | 3 | 5 | MUSNAH | TERBATAS |
| `ADM.01` | Berita acara penyusutan | — | — | PERMANEN | TERBATAS |
| `KEU.01` | Bukti pembayaran pelatihan | 2 | 8 | MUSNAH | RAHASIA |
| `PDP.01` | Dokumen identitas peserta (KTP/KK) | 1 | — | MUSNAH | SANGAT_RAHASIA |

**Tugas.**

| ID | Pekerjaan | Pemilik | Bobot | Rincian |
| :--- | :--- | :---: | :---: | :--- |
| T1-01 | Migration, enum, model `ArchiveClassification` | Hans | 3 | Enum `FinalDisposition`, `ArchiveAccessLevel`; relasi `parent/children`, `certificates` |
| T1-02 | Service pohon klasifikasi + validasi | Hans | 3 | Maks 3 level; kode unik; parent harus aktif; tolak siklus |
| T1-03 | Attach `classification_id` ke `certificates` + backfill | Hans | 2 | Command `records:backfill-classification`, default `SRT.01` |
| T1-04 | Controller + route admin klasifikasi | Salman | 2 | `/admin/classifications` CRUD, `role:admin`, audit setiap mutasi |
| T1-05 | Halaman index/form + menu sidebar | Salman | 3 | Tabel pohon, badge level, indikator permanen/musnah |
| T1-06 | Seeder JRA e-ARSIP | Salman | 2 | `ArchiveClassificationSeeder`, idempoten |
| T1-07 | Test klasifikasi | Hans | 2 | 3 level, kode ganda, hapus saat dipakai, backfill |
| T1-08 | Update ERD + PRD | Salman | 1 | `DATABASE_DESIGN_ERD.md` §3/§4, PRD Lampiran A |

**Kriteria terima.**

- Admin membuat klasifikasi 3 level; level 4 ditolak.
- Kode klasifikasi unik; menghapus klasifikasi yang sudah dipakai sertifikat ditolak.
- Sertifikat lama otomatis memiliki `classification_id = SRT.01` setelah backfill.
- `migrate:fresh --seed` menghasilkan 5 klasifikasi contoh.
- **Skenario BDD:**
  ```gherkin
  Scenario: Menghapus klasifikasi yang masih dipakai
    Given klasifikasi "SRT.01" dipakai 3 sertifikat
    When admin menghapus klasifikasi tersebut
    Then sistem menolak dengan pesan klasifikasi masih dipakai
    And kolom deleted_at klasifikasi tetap NULL
  ```

---

### Tahap 2 — Deklarasi & Kunci Arsip

**Tujuan.** Membedakan dokumen dinamis dari arsip resmi. Sertifikat yang terbit langsung
dideklarasikan sebagai `ACTIVE_RECORD` dan tidak dapat diubah.

**Fitur terkait:** `F5-REC-01`, state machine Part 6.

**Perubahan data (tabel `certificates`).**

| Kolom | Tipe | Null | Default | Keterangan |
| :--- | :--- | :---: | :--- | :--- |
| `status_siklus` | TEXT | Tidak | `ACTIVE_RECORD` | `DRAFT`, `ACTIVE_RECORD`, `INACTIVE_RECORD`, `PROPOSED_DISPOSE`, `DISPOSED`, `STATIC_ARCHIVE` |
| `is_locked` | INTEGER | Tidak | 0 | 1 = arsip resmi, tidak boleh diubah |
| `declared_at` | DATETIME | Ya | NULL | Waktu deklarasi |
| `locked_at` | DATETIME | Ya | NULL | Waktu penguncian |
| `locked_by` | INTEGER | Ya | NULL | FK `users.id` |
| `access_level` | TEXT | Tidak | `BIASA` | Disalin dari klasifikasi saat deklarasi |
| `is_vital` | INTEGER | Tidak | 0 | Disalin dari klasifikasi |

**Tugas.**

| ID | Pekerjaan | Pemilik | Bobot | Rincian |
| :--- | :--- | :---: | :---: | :--- |
| T2-01 | Migration kolom + enum `RecordStatus` | Hans | 2 | Semua nullable/default aman untuk data lama |
| T2-02 | Deklarasi otomatis saat penerbitan | Hans | 3 | `CertificateIssuer` mengisi status, lock, access, vital dalam transaksi |
| T2-03 | `RecordService::assertMutable()` + backfill | Hans | 3 | Command `records:backfill-locks`; service dipakai semua mutasi |
| T2-04 | Badge & filter status siklus di daftar sertifikat | Salman | 3 | Kolom "Siklus", filter `status_siklus`, ikon gembok |
| T2-05 | Penanda arsip resmi di halaman verifikasi | Salman | 2 | Badge "Arsip Resmi" + tanggal deklarasi (tanpa data pribadi) |
| T2-06 | Test deklarasi & guard | Hans | 2 | Sertifikat terbit terkunci; mutasi ditolak; backfill idempoten |
| T2-07 | Update PRD/ERD | Salman | 1 | Catat state machine & kolom baru |

**Kriteria terima.**

- Setiap sertifikat baru: `status_siklus=ACTIVE_RECORD`, `is_locked=1`, `locked_at` terisi.
- `RecordService::assertMutable()` melempar exception untuk arsip terkunci.
- Backfill mengunci seluruh sertifikat lama tanpa mengubah `status` lama.
- Verifikasi publik tetap hanya menampilkan kolom aman.
- **Skenario BDD:**
  ```gherkin
  Scenario: Mengubah arsip yang sudah dikunci
    Given sertifikat "PEL/2026/0001" berstatus ACTIVE_RECORD dan is_locked = 1
    When staf mencoba mengubah data arsip tersebut lewat service
    Then sistem menolak dengan pesan arsip resmi tidak dapat diubah
    And baris certificates tidak berubah
    And tidak ada audit UPDATE_CERTIFICATE
  ```

---

### Tahap 3 — Akses Berlapis & Secure Viewer

**Tujuan.** Menerapkan SKKAAD: level arsip menentukan siapa boleh melihat, mengunduh, dan mencetak.

**Fitur terkait:** `F5-RBAC-01`, `F6-VIEW-01`, `F8-PDP-01` (sebagian), Part 6 matriks akses.

**Perubahan data.**

| Tabel | Kolom | Keterangan |
| :--- | :--- | :--- |
| `users` | `access_level` TEXT default `BIASA` | Batas maksimum akses pengguna |
| `certificates` | `access_level` (dari Tahap 2) | Level arsip |
| `audit_logs` | tanpa perubahan | Aksi baru: `VIEW_DOCUMENT`, `DOWNLOAD_DOCUMENT`, `PRINT_DOCUMENT`, `DENIED_ACCESS` |

**Aturan akses.**

| Level arsip | Publik | Staf BIASA | Staf TERBATAS | Admin (RAHASIA) |
| :--- | :---: | :---: | :---: | :---: |
| BIASA | Verifikasi | View + Download | View + Download | View + Download |
| TERBATAS | No Access | No Access | View + Download | View + Download |
| RAHASIA | No Access | No Access | No Access | View + Download |
| SANGAT_RAHASIA | No Access | No Access | No Access | View only + audit wajib |

**Tugas.**

| ID | Pekerjaan | Pemilik | Bobot | Rincian |
| :--- | :--- | :---: | :---: | :--- |
| T3-01 | Migration `users.access_level` + form pengguna | Hans | 3 | Admin dapat menetapkan level; tidak boleh menurunkan diri sendiri |
| T3-02 | `CertificatePolicy` + registrasi Gate | Hans | 3 | Method `view`, `download`, `print`; dipanggil controller |
| T3-03 | Audit akses + guard route | Hans | 2 | Catat `VIEW_DOCUMENT`, `DOWNLOAD_DOCUMENT`, `DENIED_ACCESS` |
| T3-04 | Halaman secure viewer | Salman | 5 | PDF inline, watermark nama+IP+waktu (overlay CSS), badge SHA-256 |
| T3-05 | Tab audit per arsip | Salman | 3 | Daftar kronologis akses; hanya admin/auditor |
| T3-06 | Test matriks akses | Hans | 2 | 4 level × 2 peran; memastikan 403 + audit |
| T3-07 | Update PRD/ERD | Salman | 1 | Matriks akses & aksi audit baru |

**Kriteria terima.**

- Staf `BIASA` membuka arsip `RAHASIA` → 403 dan tercatat `DENIED_ACCESS`.
- Admin membuka arsip `TERBATAS` → 200 dan tercatat `VIEW_DOCUMENT`.
- Viewer menampilkan watermark berisi nama, IP, dan waktu.
- Badge `SHA-256 Verified` tampil bila hash cocok.
- **Skenario BDD:**
  ```gherkin
  Scenario: Percobaan akses arsip rahasia
    Given staf "staf@arsip.test" memiliki access_level BIASA
    And sertifikat "PEL/2026/0001" memiliki access_level RAHASIA
    When staf membuka "/admin/certificates/1/view"
    Then respons 403
    And audit_logs memuat aksi DENIED_ACCESS dengan entity_id 1
    And isi PDF tidak dikirim ke peramban
  ```

---

### Tahap 4 — Monitoring & Dashboard AP/AK

**Tujuan.** Mengubah retensi pasif menjadi peringatan aktif, serta menampilkan kesehatan kearsipan.

**Fitur terkait:** `F6-MON-01`, `F6-DASH-01`.

**Rumus yang dipakai.**

```text
AP (Angka Pemakaian) = (jumlah akses VIEW + DOWNLOAD dalam periode / total arsip aktif) × 100%
  AP < 5%  → alert kuning "Segera lakukan penyusutan arsip pasif"

AK (Angka Kecermatan) = (verifikasi tidak ditemukan / verifikasi ditemukan) × 100%
  AK > 3%  → alert merah "Sistem penyimpanan harus dievaluasi"

Status jatuh tempo per arsip:
  Hari = (tanggal_terbit + retention_active_years) - hari ini
  Status 0 AMAN      : Hari > 60
  Status 1 WARNING   : 0 <= Hari <= 60
  Status 2 EXPIRED   : Hari < 0
  Status 3 INCOMPLETE: nomor_sertifikat NULL atau klasifikasi belum diisi
```

**Tugas.**

| ID | Pekerjaan | Pemilik | Bobot | Rincian |
| :--- | :--- | :---: | :---: | :--- |
| T4-01 | Service status jatuh tempo 0–3 | Hans | 3 | Hitung dari JRA; null-safe; unit test batas 60/0 hari |
| T4-02 | Service AP/AK | Hans | 3 | Query audit & verification_logs; filter periode |
| T4-03 | Kartu AP/AK + tabel early warning di dashboard | Salman | 5 | Warna hijau/kuning/merah, tautan ke daftar arsip |
| T4-04 | Index pendukung query | Hans | 2 | `verification_logs(created_at)`, `audit_logs(action, created_at)` sudah ada; tambah bila perlu |
| T4-05 | Test rumus & ambang | Salman | 2 | AP 4,9% → alert; AK 3,1% → alert |
| T4-06 | Update PRD (metrik) | Salman | 1 | Ganti asumsi dengan rumus final |

**Kriteria terima.**

- Dashboard menampilkan AP, AK, dan jumlah arsip per status 0–3.
- Ambang alert persis sesuai rumus di atas.
- Angka nol tidak menghasilkan error (pembagian nol ditangani).
- **Skenario BDD:**
  ```gherkin
  Scenario: AK melewati ambang
    Given ada 100 verifikasi ditemukan dan 4 verifikasi tidak ditemukan dalam 30 hari
    When dashboard dibuka
    Then AK ditampilkan 4,00%
    And muncul alert merah "Sistem penyimpanan harus dievaluasi"
  ```

---

### Tahap 5 — Versi Dokumen & Check-in/Check-out

**Tujuan.** Revisi tidak menimpa berkas lama. Setiap perubahan menghasilkan versi baru dengan hash
sendiri.

**Fitur terkait:** `F5-VER-01`, Part 5 karakteristik 1.

**Perubahan data.**

Tabel baru `record_versions`:

| Kolom | Tipe | Null | Keterangan |
| :--- | :--- | :---: | :--- |
| `id` | INTEGER | Tidak | PK |
| `certificate_id` | INTEGER | Tidak | FK `certificates.id`, `CASCADE` |
| `nomor_versi` | TEXT | Tidak | `v1.0`, `v2.0` |
| `file_path` | TEXT | Tidak | Path berkas versi |
| `file_hash` | TEXT | Tidak | SHA-256 versi tersebut |
| `ocr_text` | TEXT | Ya | Disiapkan untuk Tahap 9 |
| `status_check_out` | INTEGER | Tidak | 0/1 |
| `checked_out_by` | INTEGER | Ya | FK `users.id` |
| `checked_out_at` | DATETIME | Ya | — |
| `created_by` | INTEGER | Ya | FK `users.id` |
| `created_at`, `updated_at` | DATETIME | Ya | — |

**Tugas.**

| ID | Pekerjaan | Pemilik | Bobot | Rincian |
| :--- | :--- | :---: | :---: | :--- |
| T5-01 | Migration/model `RecordVersion` + service | Hans | 3 | `snapshot(certificate, file, actor)` menghitung hash sendiri |
| T5-02 | Snapshot saat terbit & reissue | Hans | 3 | Terbit = v1.0; reissue = versi baru pada sertifikat pengganti |
| T5-03 | Test rantai versi | Hans | 2 | Dua versi tidak saling menimpa; hash berbeda; rollback bersih |
| T5-04 | Panel riwayat versi di detail sertifikat | Salman | 4 | Daftar versi, hash pendek, tombol unduh versi |
| T5-05 | UI check-in/check-out | Salman | 3 | Kunci sementara + status "sedang diedit" |
| T5-06 | Update ERD/PRD | Salman | 1 | Tabel & alur versi |

**Kriteria terima.**

- Sertifikat baru punya tepat satu versi `v1.0` dengan hash sama dengan `certificates.file_hash`.
- Reissue menghasilkan versi baru; versi lama masih dapat diunduh.
- Dua pengguna tidak dapat melakukan check-out bersamaan.
- **Skenario BDD:**
  ```gherkin
  Scenario: Check-out ganda
    Given staf A sudah melakukan check-out versi v1.0
    When staf B mencoba check-out versi yang sama
    Then sistem menolak dengan pesan dokumen sedang diedit staf A
    And status_check_out tetap 1 milik staf A
  ```

---

### Tahap 6 — Penyimpanan Fisik & Layanan Pinjam

**Tujuan.** Menghubungkan arsip digital dengan lokasi fisik dan mencatat peminjaman.

**Fitur terkait:** `F6-STR-01`, `F6-LOAN-01`, Part 3 & 4.

**Perubahan data.**

Tabel `virtual_folders`:

| Kolom | Tipe | Null | Keterangan |
| :--- | :--- | :---: | :--- |
| `id` | INTEGER | Tidak | PK |
| `classification_id` | INTEGER | Tidak | FK klasifikasi |
| `parent_id` | INTEGER | Ya | Sub-folder |
| `nama` | TEXT | Tidak | Nama map |
| `kode_kabinet` | TEXT | Ya | Kabinet |
| `kode_laci` | TEXT | Ya | Laci |
| `lokasi_fisik` | TEXT | Ya | Gedung/ruang/rak |
| `created_at`, `updated_at` | DATETIME | Ya | — |

Tabel `record_loans`:

| Kolom | Tipe | Null | Keterangan |
| :--- | :--- | :---: | :--- |
| `id` | INTEGER | Tidak | PK |
| `certificate_id` | INTEGER | Tidak | FK `certificates.id`, `RESTRICT` |
| `user_id` | INTEGER | Tidak | Peminjam |
| `jenis_layanan` | TEXT | Tidak | `INFORMASI`, `SALINAN`, `PINJAM_FISIK`, `AKSES_DIGITAL` |
| `alasan` | TEXT | Ya | — |
| `tanggal_pinjam` | DATE | Tidak | — |
| `batas_kembali` | DATE | Tidak | — |
| `tanggal_kembali` | DATE | Ya | — |
| `status` | TEXT | Tidak | `DIAJUKAN`, `DISETUJUI`, `DIPINJAM`, `DIKEMBALIKAN`, `TERLAMBAT`, `DITOLAK` |
| `disetujui_oleh` | INTEGER | Ya | FK `users.id` |
| `created_at`, `updated_at` | DATETIME | Ya | — |

**Tugas.**

| ID | Pekerjaan | Pemilik | Bobot | Rincian |
| :--- | :--- | :---: | :---: | :--- |
| T6-01 | Migration/model `VirtualFolder` + `certificates.folder_id` | Hans | 2 | FK, index, urutan kabinet/laci |
| T6-02 | Migration/model `RecordLoan` | Hans | 3 | Relasi certificate/user/approver |
| T6-03 | Service pinjam: ajukan, setujui, kembalikan, terlambat | Hans | 3 | Transisi status + audit + guard maker-checker |
| T6-04 | CRUD folder + lokasi fisik (UI admin) | Salman | 3 | Form kabinet/laci/rak; tampil di detail arsip |
| T6-05 | UI bon pinjam + out-guide + daftar pinjaman | Salman | 5 | Badge "Sedang dipinjam", jatuh tempo, filter terlambat |
| T6-06 | Test siklus pinjam | Hans | 2 | Status tidak boleh melompat; pinjam ganda ditolak |
| T6-07 | Update PRD/ERD | Salman | 1 | Tabel & alur pinjam |

**Kriteria terima.**

- Satu arsip tidak dapat dipinjam dua kali bersamaan.
- Batas kembali wajib; status `TERLAMBAT` otomatis bila melewati tanggal.
- Out-guide terlihat pada daftar arsip dan detail.
- **Skenario BDD:**
  ```gherkin
  Scenario: Pinjam arsip yang sedang dipinjam
    Given arsip "PEL/2026/0001" berstatus DIPINJAM sampai 2026-12-20
    When staf lain mengajukan pinjaman untuk arsip yang sama
    Then sistem menolak dengan pesan arsip sedang dipinjam
    And jumlah record_loans aktif tetap 1
  ```

---

### Tahap 7 — Penyusutan, Berita Acara & DPA

**Tujuan.** Pemusnahan hanya boleh terjadi setelah penilaian dan berita acara. Ini inti Part 7.

**Fitur terkait:** `F7-DIS-01`, `F7-MUS-01`, `F6-BA-01`, `F7-DPA-01`, `F7-STA-01`.

**Perubahan data.**

Tabel `disposition_requests`:

| Kolom | Tipe | Null | Keterangan |
| :--- | :--- | :---: | :--- |
| `id` | INTEGER | Tidak | PK |
| `jenis` | TEXT | Tidak | `PINDAH`, `MUSNAH`, `SERAH` |
| `classification_id` | INTEGER | Ya | FK klasifikasi |
| `status` | TEXT | Tidak | `DIAJUKAN`, `DINILAI`, `DISETUJUI`, `DITOLAK`, `SELESAI` |
| `alasan` | TEXT | Tidak | — |
| `diajukan_oleh` | INTEGER | Tidak | FK users |
| `dinilai_oleh` | INTEGER | Ya | FK users |
| `disetujui_oleh` | INTEGER | Ya | FK users |
| `decided_at` | DATETIME | Ya | — |
| `created_at`, `updated_at` | DATETIME | Ya | — |

Tabel `disposition_items`: `request_id`, `certificate_id`, `nilai_guna`, `keputusan` (MUSNAH/PERMANEN/TUNDA).

Tabel `berita_acara`: `jenis` (`ALIH_MEDIA`, `PINDAH`, `MUSNAH`, `SERAH`), `nomor_ba`, `tanggal`,
`file_path`, `file_hash`, `saksi_hukum`, `saksi_pengawas`, `pejabat_pengesah`, `created_by`.

**Tugas.**

| ID | Pekerjaan | Pemilik | Bobot | Rincian |
| :--- | :--- | :---: | :---: | :--- |
| T7-01 | Migration/model 4 tabel penyusutan | Hans | 5 | FK, enum, index status |
| T7-02 | Workflow service + maker-checker | Hans | 5 | Ajukan → nilai → setujui/tolak → eksekusi; penyetuju ≠ pengaju |
| T7-03 | Guard pemusnahan | Hans | 2 | `delete` arsip ditolak bila tidak ada BA `MUSNAH` |
| T7-04 | UI usul & keputusan | Salman | 4 | Daftar usul, detail item, form catatan, tombol setujui/tolak |
| T7-05 | Generator BA PDF + penomoran | Salman | 3 | Format `BA-MUSNAH/{urut}/{tahun}`, hash file |
| T7-06 | Ekspor DPA (XLSX/PDF) | Salman | 4 | Daftar arsip per klasifikasi/tahun |
| T7-07 | Test negatif penyusutan | Hans | 2 | Musnah tanpa BA ditolak; maker-checker; audit lengkap |
| T7-08 | Update PRD/ERD | Salman | 1 | Alur penyusutan & BA |

**Kriteria terima.**

- Tidak ada cara memusnahkan arsip tanpa `berita_acara` jenis `MUSNAH`.
- Penyetuju tidak boleh sama dengan pengaju.
- BA PDF tersimpan privat dan hash-nya tercatat.
- DPA dapat diekspor dan memuat nomor, klasifikasi, retensi, nasib akhir.
- **Skenario BDD:**
  ```gherkin
  Scenario: Memusnahkan tanpa berita acara
    Given arsip "PEL/2026/0001" sudah melewati masa retensi
    And belum ada berita acara MUSNAH yang disetujui
    When admin menjalankan aksi musnah
    Then sistem menolak dengan pesan berita acara belum tersedia
    And arsip belum dihapus
    And audit_logs tidak memuat DESTROY_RECORD
  ```

---

### Tahap 8 — Availability, Preservasi & PDP

**Tujuan.** Memastikan arsip tetap tersedia dan sesuai UU PDP. Sebagian besar pekerjaan ini adalah
infrastruktur dan kebijakan, bukan fitur layar.

**Fitur terkait:** `F8-BKP-01`, `F8-PRS-01`, `F8-PDP-01`, `F8-VIT-01`, Part 8.

**Tugas.**

| ID | Pekerjaan | Pemilik | Bobot | Rincian |
| :--- | :--- | :---: | :---: | :--- |
| T8-01 | Skrip backup 3-2-1 + runbook restore | Hans | 3 | Backup DB + storage, off-site, retensi 7/4/12 |
| T8-02 | Command `certificates:verify-hashes` + jadwal | Hans | 3 | Laporkan berkas hilang/berubah, audit `HASH_MISMATCH` |
| T8-03 | Test backup/hash | Hans | 2 | Restore ke DB scratch; deteksi satu berkas dimodifikasi |
| T8-04 | 2FA untuk admin | Salman | 5 | TOTP; wajib pada aksi setujui reissue & musnah |
| T8-05 | Retensi `verification_logs` + masking PDP | Salman | 3 | Command prune; policy retensi; masking input |
| T8-06 | SOP & dokumen kepatuhan | Salman | 2 | Emergency plan, incident log, checklist 3-2-1 |

**Kriteria terima.**

- Backup menghasilkan 3 salinan, 2 media, 1 off-site; restore drill terdokumentasi.
- `verify-hashes` melaporkan 0 selisih pada data sehat; mendeteksi berkas yang diubah.
- Admin tanpa 2FA tidak dapat menyetujui reissue atau pemusnahan.
- `verification_logs` lebih lama dari kebijakan terhapus otomatis.
- **Skenario BDD:**
  ```gherkin
  Scenario: Berkas PDF dimodifikasi di server
    Given hash sertifikat tercatat "abc..."
    And berkas PDF di disk diubah menjadi konten lain
    When perintah "certificates:verify-hashes" dijalankan
    Then laporan menandai 1 berkas tidak cocok
    And audit_logs memuat HASH_MISMATCH
  ```

---

### Tahap 9 — OCR & Full-Text Search (Opsional)

**Tujuan.** Memenuhi NFR Part 6: retrieval < 3 detik berdasarkan isi dokumen. Dikerjakan hanya bila
dosen menuntut full-text.

**Fitur terkait:** `F5-SRC-01`, `F6-IMP-01`.

**Perubahan data.**

- `record_versions.ocr_text` (sudah disiapkan pada Tahap 5).
- Tabel virtual FTS5 `record_versions_fts` (SQLite) atau index full-text engine produksi.
- `data_imports` diaktifkan kembali untuk unggah pindai.

**Tugas.**

| ID | Pekerjaan | Pemilik | Bobot | Rincian |
| :--- | :--- | :---: | :---: | :--- |
| T9-01 | Pipeline OCR | Salman | 5 | Ekstraksi teks PDF/scan, validasi 300 dpi, simpan ke `ocr_text` |
| T9-02 | FTS5 index + query pencarian | Hans | 5 | Sinkronisasi trigger, fallback `LIKE` bila FTS tidak tersedia |
| T9-03 | UI pencarian isi + highlight | Salman | 3 | Kotak "cari di dalam dokumen", tampilkan cuplikan |
| T9-04 | Test FTS & performa | Hans | 3 | 10.000 baris, target < 3 detik (ukur nyata, bukan klaim) |

**Kriteria terima.**

- Pencarian frasa di dalam PDF menemukan dokumen.
- Waktu pencarian terukur < 3 detik pada dataset uji.
- OCR gagal tidak menghalangi penerbitan sertifikat (diproses terpisah).

---

## 4. Pembagian Tugas

### 4.1 Total beban

| Pemilik | Fokus | Tahap 1 | 2 | 3 | 4 | 5 | 6 | 7 | 8 | 9 | **Total** |
| :--- | :--- | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **Hans** | Core, auth, sertifikasi, workflow, deployment | 10 | 10 | 10 | 8 | 8 | 10 | 14 | 8 | 8 | **86** |
| **Salman** | Data, laporan, UI, retensi, verifikasi | 8 | 6 | 9 | 8 | 8 | 9 | 12 | 10 | 8 | **78** |

### 4.2 Aturan pembagian

- **Hans** memegang migration, service inti, policy/gate, generator PDF/BA, dan deployment.
- **Salman** memegang data seed, halaman Blade, laporan/ekspor, monitoring, dan dokumen SOP.
- **Semua migration dan perubahan skema direview Salman** sebelum merge; **semua UI direview Hans**.
- Tugas yang menyentuh otorisasi wajib direview berdua.
- Tidak ada satu tahap yang dikerjakan hanya oleh satu orang tanpa review.

### 4.3 RACI artefak kunci

| Artefak | Hans | Salman |
| :--- | :---: | :---: |
| Migration & ERD | **R/A** | C |
| Service domain & policy | **R/A** | C |
| Halaman Blade & komponen | C | **R/A** |
| Seeder & data JRA | C | **R/A** |
| Test fitur | **R** | C |
| Test UI/ekspor | C | **R** |
| Dokumen PRD/ERD | C | **R** |
| Review PR | **A** (core) | **A** (UI/data) |

`R` = mengerjakan, `A` = menyetujui, `C` = dikonsultasikan.

---

## 5. Master Backlog (ringkas)

| Tahap | ID | Fitur | Pemilik | Bobot |
| :---: | :--- | :--- | :---: | :---: |
| 1 | T1-01–T1-03 | Klasifikasi: skema, service, backfill | Hans | 8 |
| 1 | T1-04–T1-06, T1-08 | Klasifikasi: UI, seeder, dokumen | Salman | 8 |
| 1 | T1-07 | Test klasifikasi | Hans | 2 |
| 2 | T2-01–T2-03, T2-06 | Kunci arsip: skema, deklarasi, guard, test | Hans | 10 |
| 2 | T2-04, T2-05, T2-07 | Badge, verifikasi, dokumen | Salman | 6 |
| 3 | T3-01–T3-03, T3-06 | Akses: level, policy, audit, test | Hans | 10 |
| 3 | T3-04, T3-05, T3-07 | Viewer, tab audit, dokumen | Salman | 8 |
| 4 | T4-01, T4-02, T4-04 | Status, AP/AK, index | Hans | 8 |
| 4 | T4-03, T4-05, T4-06 | Dashboard, test, dokumen | Salman | 8 |
| 5 | T5-01–T5-03 | Versi: skema, snapshot, test | Hans | 8 |
| 5 | T5-04–T5-06 | Panel versi, check-out, dokumen | Salman | 8 |
| 6 | T6-01–T6-03, T6-06 | Folder, loan, service, test | Hans | 10 |
| 6 | T6-04, T6-05, T6-07 | UI folder, bon pinjam, dokumen | Salman | 9 |
| 7 | T7-01–T7-03, T7-07 | Skema, workflow, guard, test | Hans | 14 |
| 7 | T7-04–T7-06, T7-08 | UI, BA PDF, DPA, dokumen | Salman | 12 |
| 8 | T8-01–T8-03 | Backup, hash audit, test | Hans | 8 |
| 8 | T8-04–T8-06 | 2FA, PDP, SOP | Salman | 10 |
| 9 | T9-02, T9-04 | FTS, test performa | Hans | 8 |
| 9 | T9-01, T9-03 | OCR, UI pencarian | Salman | 8 |

> Tabel ringkas ini untuk perencanaan sprint. Rincian tiap tugas ada pada §3.

---

## 6. QA & Kriteria Rilis

### 6.1 Gerbang per tahap

| Gerbang | Perintah | Lulus bila |
| :--- | :--- | :--- |
| Lint | `composer lint:check` | exit 0 |
| Test | `php artisan test` | 0 gagal |
| Build | `npm run build` | exit 0 |
| Migrasi | `php artisan migrate:fresh --seed` di DB scratch | tidak ada error |
| Audit | `composer audit --locked` | 0 advisory |
| Regresi | smoke test `/`, `/verify`, `/api/verify` | 200, data aman |

### 6.2 Matriks test negatif (wajib, dari Part 6)

| Skenario | Tahap | Ekspektasi |
| :--- | :---: | :--- |
| Edit arsip `ACTIVE_RECORD` | 2 | Ditolak |
| Akses arsip `RAHASIA` oleh staf biasa | 3 | 403 + `DENIED_ACCESS` |
| Musnah tanpa BA | 7 | Ditolak + audit tidak ada |
| Manipulasi file PDF | 8 | `HASH_MISMATCH` |
| Pinjam ganda | 6 | Ditolak |
| Check-out ganda | 5 | Ditolak |
| Hapus klasifikasi yang dipakai | 1 | Ditolak |

### 6.3 Bukti yang disimpan

- Tangkapan layar halaman baru.
- Log test (jumlah test & assertion).
- Hasil `migrate:fresh --seed` pada DB scratch.
- Catatan demo per tahap untuk laporan/UAT.

---

## 7. Risiko & Mitigasi

| Risiko | Tahap | Dampak | Mitigasi |
| :--- | :---: | :--- | :--- |
| Data lama tidak punya klasifikasi | 1 | Sertifikat tanpa JRA | Backfill default `SRT.01` + laporan arsip tanpa klasifikasi |
| Perubahan status mengganggu verifikasi publik | 2 | Sertifikat lama tidak tampil | Verifikasi tetap membaca `status`, bukan `status_siklus` |
| Policy terlalu ketat mengunci staf | 3 | Operasional berhenti | Default `access_level=BIASA`; uji UAT per peran |
| Watermark CSS mudah dilewati | 3 | Klaim keamanan berlebihan | Nyatakan sebagai pencegah visual; jangan klaim DRM |
| Query AP/AK berat | 4 | Dashboard lambat | Index + batas periode + cache 5 menit |
| Versi file menggandakan penyimpanan | 5 | Disk penuh | Simpan hanya versi yang berubah; kebijakan hapus versi lama |
| Pemusnahan salah | 7 | Kehilangan bukti | Maker-checker, BA wajib, soft delete, backup sebelum eksekusi |
| 2FA memutus alur admin | 8 | Admin terkunci | Kode pemulihan + prosedur reset |
| OCR mahal | 9 | Waktu & biaya | Opsional, diproses di antrean, bukan saat terbit |

---

## 8. Yang Sengaja Ditunda

| Fitur | Alasan | Kapan |
| :--- | :--- | :--- |
| TTE (tanda tangan elektronik tersertifikasi) | Butuh integrasi BSrE/PSrE dan biaya | Setelah keputusan dosen |
| Enkripsi at-rest | Butuh infrastruktur (LUKS/disk terenkripsi) | Bersamaan deployment |
| Multi-tenant | Di luar lingkup satu lembaga | Fase lanjut |
| Penyerahan arsip statis ke ANRI/LKD/LKPT | Butuh relasi lintas lembaga | Setelah Tahap 7 stabil |
| PDF/A & migrasi format | Butuh pipeline khusus | Setelah Tahap 8 |
| Notifikasi email/WA | `MAIL_MAILER=log`, belum ada SMTP | Setelah keputusan operasional |

---

## 9. Traceability Tahap → Materi

| Tahap | Part 5 | Part 6 | Part 7 | Part 8 |
| :---: | :---: | :---: | :---: | :---: |
| 1 Klasifikasi & JRA | ✔ | ✔ | ✔ | |
| 2 Deklarasi & kunci | ✔ | ✔ | | |
| 3 Akses & viewer | ✔ | ✔ | | ✔ |
| 4 Monitoring AP/AK | | ✔ | ✔ | |
| 5 Versi dokumen | ✔ | ✔ | | |
| 6 Penyimpanan & pinjam | ✔ | ✔ | | |
| 7 Penyusutan & BA | | ✔ | ✔ | |
| 8 Availability & PDP | | | | ✔ |
| 9 OCR & FTS | ✔ | ✔ | | |

---

## 10. Checklist Mulai

1. Jawab dulu 8 keputusan pada `analisis-materi-5-8.md` §12 — terutama jenis arsip dan JRA.
2. Buat branch `feat/tahap-1-klasifikasi` dari `main` terbaru.
3. Jalankan baseline: `composer ci` dan `npm run build` harus hijau sebelum menulis kode.
4. Kerjakan Tahap 1 sesuai §3; buat PR dengan judul `feat(klasifikasi): tambah master klasifikasi dan JRA`.
5. Review silang: Hans review UI Salman, Salman review migration/service Hans.
6. Setelah merge, perbarui `docs/prd/DATABASE_DESIGN_ERD.md` dan `docs/prd/PRD_e-ARSIP.md`.
7. Baru lanjut Tahap 2.

**Urutan commit yang disarankan untuk Tahap 1:**

```text
feat(klasifikasi): tambah enum dan migrasi archive_classifications
feat(klasifikasi): tambah model dan service pohon klasifikasi
feat(klasifikasi): hubungkan sertifikat ke klasifikasi
feat(klasifikasi): tambah CRUD admin klasifikasi
feat(klasifikasi): tambah seeder JRA e-ARSIP
test(klasifikasi): cakup validasi level, kode unik, dan guard hapus
docs(erd): catat tabel klasifikasi dan kolom sertifikat
```
