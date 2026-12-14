# Activity Diagrams — e-ARSIP

| Metadata | Keterangan |
| :--- | :--- |
| **Versi Dokumen** | 1.0 |
| **Status** | Conditionally Approved (mengikuti `PRD_e-ARSIP.md` §7.8) |
| **Dokumen Induk** | [`PRD_e-ARSIP.md`](PRD_e-ARSIP.md) |
| **Spesifikasi** | [`USE_CASE_SPECIFICATIONS.md`](USE_CASE_SPECIFICATIONS.md) |
| **Tanggal Efektif** | 2026-12-14 |
| **Changelog v1.0** | Terbit awal: 19 diagram aktivitas, satu per use case, dengan swimlane dan node kegagalan |

**Konvensi.**

- Setiap diagram dimulai dari node `Mulai` dan berakhir pada `Selesai` atau node kegagalan bernama.
  Tidak ada cabang yang menggantung di tepi.
- Swimlane memakai `subgraph` per aktor. Bila hanya satu aktor, swimlane tetap ditulis agar
  konsisten.
- Langkah yang menentukan kebenaran (validasi, penguncian, penulisan status, audit) digambar
  sebagai node, bukan disembunyikan dalam satu kotak "proses".
- Label memakai bahasa domain (mis. `status_kelulusan = lulus`), bukan label antarmuka
  ("klik tombol hijau").

---

## 1. UC-AUTH-01 — Login / Logout

```mermaid
flowchart TD
    subgraph PENGGUNA["Pengguna"]
        S((Mulai))
        A["Buka /login"]
        B["Kirim email + kata sandi"]
        Z1((Selesai))
        Z2((Gagal: 429))
        Z3((Gagal: kredensial))
    end

    subgraph SISTEM["Sistem"]
        C{"Masih di bawah 5 percobaan/menit?"}
        D["Normalisasi email ke lowercase"]
        E{"Auth::attempt + is_active = true"}
        F["Regenerasi ID sesi"]
        G["Perbarui last_login_at"]
        H["Tulis audit LOGIN"]
        I["Dashboard"]
        J["Tulis audit LOGOUT + invalidate sesi"]
        K["Halaman login + pesan"]
    end

    S --> A --> B --> C
    C -->|Tidak| Z2
    C -->|Ya| D --> E
    E -->|Gagal| Z3
    E -->|Berhasil| F --> G --> H --> I --> Z1
    I -->|Logout| J --> Z1
    Z3 --> K --> Z1
```

**Langkah teknis yang harus ada di kode:** `throttle:5,1` pada route POST, `Auth::attempt` dengan
kondisi `is_active`, `session()->regenerate()`, dan `EnsureUserIsActive` pada grup middleware web.

---

## 2. UC-AUTH-02 — Ubah Kata Sandi

```mermaid
flowchart TD
    subgraph PENGGUNA["Staf Arsip / Admin"]
        S((Mulai))
        A["Buka /profile"]
        B["Kirim kata sandi lama, baru, konfirmasi"]
        Z((Selesai))
        Z1((Gagal: validasi))
    end

    subgraph SISTEM["Sistem"]
        C{"Sesi valid?"}
        D{"current_password cocok?"}
        E{"Konfirmasi cocok dan panjang cukup?"}
        F["Hash kata sandi baru"]
        G["Simpan users.password"]
        H["Tulis audit PASSWORD_CHANGE"]
        I["Pesan berhasil"]
        J["Redirect /login"]
    end

    S --> A --> B --> C
    C -->|Tidak| J --> Z
    C -->|Ya| D
    D -->|Tidak| Z1
    D -->|Ya| E
    E -->|Tidak| Z1
    E -->|Ya| F --> G --> H --> I --> Z
```

**Langkah teknis:** `current_password` diverifikasi oleh rule bawaan; panjang minimum harus satu
nilai di seluruh aplikasi (PRD §7.8-5); cast `hashed` pada model `User` yang melakukan hashing.

---

## 3. UC-ADM-01 — Kelola Pengguna

```mermaid
flowchart TD
    subgraph ADMIN["Admin"]
        S((Mulai))
        A["Buka /admin/users"]
        B["Pilih tambah atau edit"]
        C["Kirim nama, email, peran, status, kata sandi"]
        D["Tekan toggle aktif"]
        Z((Selesai))
        Z1((Gagal: 403))
        Z2((Gagal: validasi))
        Z3((Gagal: akun sendiri))
    end

    subgraph SISTEM["Sistem"]
        R{"role = admin?"}
        E["Normalisasi email"]
        F{"Email unik case-insensitive?"}
        G{"Peran dan panjang kata sandi valid?"}
        H{"Akun yang diedit = akun sendiri?"}
        I["Simpan users + is_active"]
        J["Tulis audit CREATE/UPDATE/ACTIVATE/DEACTIVATE"]
        K["Daftar pengguna"]
    end

    S --> A --> B --> C --> R
    R -->|Tidak| Z1
    R -->|Ya| E --> F
    F -->|Tidak| Z2
    F -->|Ya| G
    G -->|Tidak| Z2
    G -->|Ya| H
    H -->|Ya, menurunkan peran atau menonaktifkan| Z3
    H -->|Tidak| I --> J --> K --> Z
    D --> H
```

**Langkah teknis:** dua FormRequest (`StoreUserRequest`, `UpdateUserRequest`) memeriksa
`authorize()`; unique index `ux_users_email` pada `lower(email)` menjadi jaring database; audit
menyimpan payload `nama, email, role, is_active` sebelum dan sesudah.

---

## 4. UC-PRG-01 — Kelola Program

```mermaid
flowchart TD
    subgraph STAF["Staf Arsip / Admin"]
        S((Mulai))
        A["Buka /admin/programs"]
        B["Isi formulir program"]
        C["Tekan hapus"]
        Z((Selesai))
        Z1((Gagal: validasi))
        Z2((Gagal: masih punya angkatan))
    end

    subgraph SISTEM["Sistem"]
        D{"kode_program unik dan nilai_min_lulus 0-100?"}
        E["Simpan programs"]
        F["Kembali ke daftar"]
        G{"batches()->exists()?"}
        H["Soft delete: isi deleted_at"]
    end

    S --> A --> B --> D
    D -->|Tidak| Z1
    D -->|Ya| E --> F --> Z
    A --> C --> G
    G -->|Ya| Z2
    G -->|Tidak| H --> F
```

**Langkah teknis:** `Rule::unique('programs','kode_program')->ignore($program?->id)`; hapus hanya
soft delete; program terarsip tidak muncul di `Program::where('is_active', true)` pada form angkatan.

---

## 5. UC-BTC-01 — Kelola Angkatan & Pertemuan

```mermaid
flowchart TD
    subgraph STAF["Staf Arsip / Admin"]
        S((Mulai))
        A["Buka /admin/batches"]
        B["Isi formulir angkatan"]
        C["Tambah pertemuan"]
        D["Tekan hapus angkatan"]
        Z((Selesai))
        Z1((Gagal: validasi))
        Z2((Gagal: masih ada peserta))
    end

    subgraph SISTEM["Sistem"]
        E{"kode_batch unik, tahun 2000-2100, tanggal selesai >= mulai?"}
        F["Simpan batches"]
        G{"(batch_id, pertemuan_ke) unik?"}
        H["Simpan training_sessions"]
        I{"enrollments denganTrashed ada?"}
        J["Soft delete batch"]
    end

    S --> A --> B --> E
    E -->|Tidak| Z1
    E -->|Ya| F --> Z
    F --> C --> G
    G -->|Tidak| Z1
    G -->|Ya| H --> Z
    A --> D --> I
    I -->|Ya| Z2
    I -->|Tidak| J --> Z
```

**Langkah teknis:** validasi tanggal memakai `after_or_equal:tanggal_mulai`; pengecekan hapus
memakai `withTrashed()` agar enrollment terhapus tetap memblokir; unique `(batch_id, pertemuan_ke)`.

---

## 6. UC-PES-01 — Pendaftaran Peserta

```mermaid
flowchart TD
    subgraph STAF["Staf Arsip / Admin"]
        S((Mulai))
        A["Buka detail angkatan"]
        B["Kirim NIK, nama, email, telepon, tanggal daftar"]
        Z((Selesai))
        Z1((Gagal: NIK / validasi))
        Z2((Gagal: duplikat))
        Z3((Gagal: kuota))
    end

    subgraph SISTEM["Sistem"]
        C{"NIK 16 digit dan input valid?"}
        D["Cari participant denganTrashed by NIK"]
        E{"Sudah ada enrollment di angkatan ini?"}
        F{"kuota terisi penuh?"}
        G["BEGIN TRANSACTION"]
        H["Buat participant bila belum ada"]
        I["Restore participant bila soft-deleted"]
        J["Buat enrollment status belum_dinilai"]
        K["COMMIT + pesan berhasil"]
        L["ROLLBACK"]
    end

    S --> A --> B --> C
    C -->|Tidak| Z1
    C -->|Ya| D --> E
    E -->|Ya| Z2
    E -->|Tidak| F
    F -->|Ya| Z3
    F -->|Tidak| G --> H --> I --> J --> K --> Z
    G -->|Exception| L --> Z1
```

**Langkah teknis:** transaksi mencakup pembuatan peserta dan enrollment; unique index
`ux_enrollments_participant_batch` mencegah duplikasi bila dua permintaan berbarengan; data
peserta lama **tidak** diperbarui.

---

## 7. UC-PES-02 — Pencarian Peserta

```mermaid
flowchart TD
    subgraph STAF["Staf Arsip / Admin"]
        S((Mulai))
        A["Buka /admin/participants"]
        B["Isi filter NIK / nama / tahun / angkatan"]
        Z((Selesai))
        Z1((Gagal: validasi filter))
    end

    subgraph SISTEM["Sistem"]
        C{"Filter valid?"}
        D["Bangun query LIKE %q% dan filter relasi"]
        E["Paginasi 20 + withQueryString"]
        F{"Ada hasil?"}
        G["Tampilkan tabel peserta"]
        H["Empty state + reset filter"]
    end

    S --> A --> B --> C
    C -->|Tidak| Z1
    C -->|Ya| D --> E --> F
    F -->|Ya| G --> Z
    F -->|Tidak| H --> Z
```

**Langkah teknis:** `whereHas('participant', ...)` dan `whereHas('batch', ...)`; `LIKE '%q%'`
tidak memakai index nama (PRD §7.8-12); hasil kosong wajib memberi jalan keluar.

---

## 8. UC-ABS-01 — Catat Absensi

```mermaid
flowchart TD
    subgraph STAF["Staf Arsip / Admin"]
        S((Mulai))
        A["Buka detail angkatan"]
        B["Pilih pertemuan"]
        C["Isi status per peserta"]
        Z((Selesai))
        Z1((Gagal: 422 ID asing))
        Z2((Gagal: status tidak valid))
        Z3((Gagal: pertemuan bukan milik angkatan))
    end

    subgraph SISTEM["Sistem"]
        D{"training_session.batch_id = batch?"}
        E{"Semua enrollment_id milik angkatan?"}
        F["BEGIN TRANSACTION"]
        G{"Status kosong?"}
        H["Delete baris attendance"]
        I["updateOrCreate attendance + dicatat_oleh"]
        J["COMMIT + pesan berhasil"]
    end

    S --> A --> B --> C --> D
    D -->|Tidak| Z3
    D -->|Ya| E
    E -->|Tidak| Z1
    E -->|Ya| F --> G
    G -->|Ya| H --> J
    G -->|Tidak| I --> J
    I -->|Enum tidak valid| Z2
    J --> Z
```

**Langkah teknis:** satu transaksi untuk seluruh matriks; status kosong berarti **hapus** baris,
bukan menyimpan `NULL`; `dicatat_oleh` diisi dari sesi.

---

## 9. UC-NIL-01 — Input Nilai & Kelulusan

```mermaid
flowchart TD
    subgraph STAF["Staf Arsip / Admin"]
        S((Mulai))
        A["Buka detail angkatan"]
        B["Isi nilai akhir"]
        Z((Selesai))
        Z1((Gagal: nilai di luar 0-100))
        Z2((Gagal: enrollment bukan milik angkatan))
    end

    subgraph SISTEM["Sistem"]
        C{"enrollment.batch_id = batch?"}
        D{"Nilai kosong?"}
        E["status_kelulusan = belum_dinilai, nilai_akhir = NULL"]
        F{"nilai >= programs.nilai_min_lulus?"}
        G["status_kelulusan = lulus"]
        H["status_kelulusan = tidak_lulus"]
        I["Simpan enrollment"]
    end

    S --> A --> B --> C
    C -->|Tidak| Z2
    C -->|Ya| D
    D -->|Ya| E --> I --> Z
    D -->|Tidak| F
    F -->|Ya| G --> I --> Z
    F -->|Tidak| H --> I --> Z
    B -->|di luar 0-100| Z1
```

**Langkah teknis:** ambang dibaca dari `batch->program->nilai_min_lulus`, bukan konstanta; nilai
kosong mengembalikan status ke `belum_dinilai` tetapi tidak membatalkan sertifikat yang sudah ada.

---

## 10. UC-SERT-01 — Terbitkan Sertifikat

```mermaid
flowchart TD
    subgraph STAF["Staf Arsip / Admin"]
        S((Mulai))
        A["Pilih enrollment"]
        B["Tekan terbitkan"]
        Z((Selesai))
        Z1((Gagal: tidak lulus))
        Z2((Gagal: sudah ada sertifikat aktif))
        Z3((Gagal: tidak ada template))
        Z4((Gagal: nomor/IO))
    end

    subgraph SISTEM["Sistem"]
        C{"status_kelulusan = lulus?"}
        D{"Ada certificates status aktif?"}
        E["Ambil template aktif versi tertinggi"]
        F["Alokasi nomor: INSERT OR IGNORE + UPDATE RETURNING"]
        G["qr_token = 48 acak"]
        H["Render PDF A4 landscape + QR + tanda tangan"]
        I["Simpan PDF ke disk privat"]
        J["BEGIN TRANSACTION"]
        K["INSERT certificates + file_hash"]
        L["Audit ISSUE_CERTIFICATE"]
        M["COMMIT + tampilkan nomor"]
        N["ROLLBACK + hapus PDF"]
    end

    S --> A --> B --> C
    C -->|Tidak| Z1
    C -->|Ya| D
    D -->|Ya| Z2
    D -->|Tidak| E --> F
    F -->|Pelanggaran unik setelah retry| Z4
    F --> G --> H --> I --> J --> K --> L --> M --> Z
    J -->|Exception| N --> Z4
    I -->|Gagal tulis| Z4
```

**Langkah teknis:** nomor dialokasikan **sebelum** transaksi sertifikat; PDF dirender dan disimpan
sebelum insert database; bila insert gagal, PDF dihapus (kompensasi). Partial unique index
`ux_certificates_active_enrollment` adalah kontrol terakhir.

---

## 11. UC-SERT-02 — Terbitkan Massal

```mermaid
flowchart TD
    subgraph STAF["Staf Arsip / Admin"]
        S((Mulai))
        A["Pilih angkatan"]
        B["Tekan terbitkan semua"]
        Z((Selesai))
        Z1((Gagal: angkatan tidak ada))
    end

    subgraph SISTEM["Sistem"]
        C["Hitung skipped: lulus + sudah punya sertifikat aktif"]
        D["Ambil kandidat lulus tanpa sertifikat aktif, chunk 50"]
        E{"Masih ada kandidat?"}
        F["Panggil UC-SERT-01 untuk kandidat"]
        G{"Berhasil?"}
        H["issued = issued + 1"]
        I["failed = failed + 1, simpan pesan per enrollment"]
        J["Ringkasan issued / skipped / failed"]
    end

    S --> A --> B --> C --> D --> E
    E -->|Tidak| J --> Z
    E -->|Ya| F --> G
    G -->|Ya| H --> E
    G -->|Tidak| I --> E
    B -->|batch tidak ditemukan| Z1
```

**Langkah teknis:** setiap kandidat memakai transaksi sendiri (isolasi kegagalan); error tidak
membatalkan yang lain; `issued + skipped + failed` harus sama dengan jumlah kandidat + skipped.

---

## 12. UC-SERT-03 — Kelola Template Sertifikat

```mermaid
flowchart TD
    subgraph ADMIN["Admin (target spec)"]
        S((Mulai))
        A["Buka /admin/certificate-template"]
        B["Isi nama/jabatan, unggah gambar, atau centang hapus"]
        C["Simpan"]
        Z((Selesai))
        Z1((Gagal: bukan gambar / >1 MB))
        Z2((Gagal: tidak ada template aktif))
        Z3((Gagal: 403 untuk staf))
    end

    subgraph SISTEM["Sistem"]
        D{"role = admin?"}
        E{"Template aktif ada?"}
        F{"Berkas valid?"}
        G["Simpan berkas baru ke disk privat"]
        H["Hapus berkas lama"]
        I["Update kolom template"]
        J["Audit UPDATE_CERTIFICATE_TEMPLATE"]
        K["Pesan berhasil"]
    end

    S --> A --> D
    D -->|Tidak| Z3
    D -->|Ya| E
    E -->|Tidak| Z2
    E -->|Ya| B --> C --> F
    F -->|Tidak| Z1
    F -->|Ya| G --> H --> I --> J --> K --> Z
    C -->|hapus_tanda_tangan = true| H
```

**Langkah teknis:** validasi `image|mimes:png,jpg,jpeg|max:1024`; urutan hapus-lama setelah
simpan-baru mencegah kehilangan tanda tangan bila unggahan gagal; audit menyimpan kedua sisi.

---

## 13. UC-SERT-04 — Unduh Sertifikat

```mermaid
flowchart TD
    subgraph STAF["Staf Arsip / Admin"]
        S((Mulai))
        A["Tekan unduh pada daftar sertifikat"]
        Z((Selesai: berkas terunduh))
        Z1((Gagal: 404 berkas tidak ada))
        Z2((Gagal: 403 peran))
        Z3((Gagal: redirect login))
    end

    subgraph SISTEM["Sistem"]
        C{"Sesi valid?"}
        D{"Peran diizinkan?"}
        E{"file_path terisi dan berkas ada di disk?"}
        F["Sanitasi nama berkas"]
        G["Stream download application/pdf"]
    end

    S --> A --> C
    C -->|Tidak| Z3
    C -->|Ya| D
    D -->|Tidak| Z2
    D -->|Ya| E
    E -->|Tidak| Z1
    E -->|Ya| F --> G --> Z
```

**Langkah teknis:** PDF tidak pernah berada di `public/`; route adalah satu-satunya jalur unduhan;
`file_hash` tersimpan tetapi tidak dibandingkan (celah yang dinyatakan).

---

## 14. UC-VRF-01 — Verifikasi Sertifikat

```mermaid
flowchart TD
    subgraph PUBLIK["Publik"]
        S((Mulai))
        A["Buka /verify, pindai QR, atau panggil API"]
        B["Kirim nomor atau token"]
        Z((Selesai))
        Z1((Gagal: 429))
        Z2((Gagal: validasi input))
        Z3((Gagal: token tidak sesuai pola 404))
    end

    subgraph SISTEM["Sistem"]
        C{"Di bawah batas throttle?"}
        D{"Input valid?"}
        E["Baca v_public_certificate (nomor) atau join qr_token"]
        F{"Data ditemukan?"}
        G["hasil = tidak_ditemukan"]
        H{"status = aktif?"}
        I["hasil = valid"]
        J["hasil = dibatalkan"]
        K["Tulis verification_logs: input, certificate_id, hasil, IP, UA"]
        L["Tampilkan hasil / JSON kolom aman"]
    end

    S --> A --> B --> C
    C -->|Tidak| Z1
    C -->|Ya| D
    D -->|Tidak| Z2
    D -->|Ya| E --> F
    F -->|Tidak| G --> K
    F -->|Ya| H
    H -->|Ya| I --> K
    H -->|Tidak| J --> K
    K --> L --> Z
    B -->|token tidak cocok regex| Z3
```

**Langkah teknis:** throttle berjalan sebelum controller sehingga permintaan yang ditolak tidak
tercatat; view hanya memuat kolom aman; hasil `diganti` dan `dibatalkan` sama-sama dipetakan ke
`dibatalkan` agar publik tahu nomor tidak lagi valid.

---

## 15. UC-RIL-01 — Penerbitan Ulang

```mermaid
flowchart TD
    subgraph STAF["Staf Arsip"]
        S((Mulai))
        A["Buka /admin/reissues/create"]
        B["Kirim nomor sertifikat + alasan"]
        C["Proses permohonan disetujui"]
        Z((Selesai))
        Z1((Gagal: nomor tidak ada))
        Z2((Gagal: sertifikat tidak aktif))
        Z3((Gagal: permohonan terbuka sudah ada))
        Z4((Gagal: status bukan disetujui))
        Z5((Gagal: penerbitan pengganti))
    end

    subgraph ADMIN["Admin"]
        D["Buka detail permohonan"]
        E["Setujui atau tolak + catatan"]
        Z6((Gagal: penyetuju = pengaju))
        Z7((Gagal: tolak tanpa catatan))
    end

    subgraph SISTEM["Sistem"]
        F{"Sertifikat ditemukan?"}
        G{"status = aktif?"}
        H{"Ada reissue diajukan/disetujui lain?"}
        I["Buat reissue diajukan + audit CREATE_REISSUE"]
        J{"Status = diajukan dan penyetuju beda?"}
        K["Set disetujui/ditolak + decided_at + catatan + audit"]
        L{"Status = disetujui?"}
        M["BEGIN TRANSACTION"]
        N["Sertifikat lama -> diganti"]
        O["Terbitkan sertifikat baru aktif"]
        P["Isi replaced_by_id dan new_certificate_id"]
        Q["Reissue -> selesai, audit REISSUE + REPLACE_CERTIFICATE"]
        R["COMMIT"]
        T["ROLLBACK + hapus PDF baru"]
    end

    S --> A --> B --> F
    F -->|Tidak| Z1
    F -->|Ya| G
    G -->|Tidak| Z2
    G -->|Ya| H
    H -->|Ya| Z3
    H -->|Tidak| I --> D --> E --> J
    J -->|Tidak| Z6
    J -->|Ya| K
    E -->|Tolak tanpa catatan| Z7
    K --> C --> L
    L -->|Tidak| Z4
    L -->|Ya| M --> N --> O --> P --> Q --> R --> Z
    M -->|Exception| T --> Z5
```

**Langkah teknis:** urutan `N → O` wajib; partial unique index akan menolak `O` bila `N` belum
commit; PDF baru dihapus pada rollback karena filesystem tidak ikut transaksi; audit mencatat kedua
sisi (`REISSUE` dan `REPLACE_CERTIFICATE`).

---

## 16. UC-RIL-02 — Setujui / Tolak Reissue

```mermaid
flowchart TD
    subgraph ADMIN["Admin"]
        S((Mulai))
        A["Buka detail permohonan"]
        B["Isi catatan keputusan"]
        C["Tekan setujui / tolak"]
        Z((Selesai))
        Z1((Gagal: 403 staf))
        Z2((Gagal: catatan tolak kosong))
        Z3((Gagal: penyetuju = pengaju))
        Z4((Gagal: sudah diputuskan))
    end

    subgraph SISTEM["Sistem"]
        D{"role = admin?"}
        E{"status = diajukan?"}
        F{"actor.id != diproses_oleh?"}
        G{"Aksi tolak dan catatan kosong?"}
        H["Update status, disetujui_oleh, decided_at, catatan"]
        I["Audit APPROVE_REISSUE / REJECT_REISSUE"]
        J["Pesan hasil"]
    end

    S --> A --> B --> C --> D
    D -->|Tidak| Z1
    D -->|Ya| E
    E -->|Tidak| Z4
    E -->|Ya| F
    F -->|Tidak| Z3
    F -->|Ya| G
    G -->|Ya| Z2
    G -->|Tidak| H --> I --> J --> Z
```

**Langkah teknis:** pemeriksaan identitas dan status berada di service, bukan hanya di controller,
agar dua jalur (setujui/tolak) tidak dapat melewatinya.

---

## 17. UC-RPT-01 — Rekap & Ekspor Kelulusan

```mermaid
flowchart TD
    subgraph STAF["Staf Arsip / Admin"]
        S((Mulai))
        A["Buka /admin/reports/graduation"]
        B["Isi rentang tanggal (opsional)"]
        C["Pilih ekspor xlsx atau pdf"]
        Z((Selesai))
        Z1((Gagal: tanggal tidak berpasangan))
        Z2((Gagal: to < from))
        Z3((Gagal: format tidak dikenal 404))
    end

    subgraph SISTEM["Sistem"]
        D{"from dan to diisi berpasangan?"}
        E{"to >= from?"}
        F["Query enrollment pada batch selesai, batch/peserta tidak terhapus"]
        G["Group by program + tahun; hitung total/lulus/tidak/belum"]
        H["Tampilkan tabel rekap"]
        I["Tulis audit EXPORT"]
        J{"format = xlsx?"}
        K["Unduh XLSX"]
        L["Unduh PDF A4 landscape"]
    end

    S --> A --> B --> D
    D -->|Tidak| Z1
    D -->|Ya| E
    E -->|Tidak| Z2
    E -->|Ya| F --> G --> H --> Z
    H --> C --> J
    J -->|Ya| I --> K --> Z
    J -->|Tidak| I --> L --> Z
    C -->|format lain| Z3
```

**Langkah teknis:** filter yang sama dipakai untuk tampilan dan ekspor; audit menulis filter dan
jumlah baris sehingga hasil ekspor dapat direproduksi.

---

## 18. UC-RET-01 — Retensi & Pemulihan

```mermaid
flowchart TD
    subgraph ADMIN["Admin"]
        S((Mulai))
        A["Buka /admin/retention"]
        B["Buat/ubah kebijakan"]
        C["Pulihkan peserta"]
        Z((Selesai))
        Z1((Gagal: nama duplikat / masa di luar 1-100))
        Z2((Gagal: peserta tidak ditemukan))
    end

    subgraph SCHEDULER["Scheduler"]
        D["02:00 retention:archive-alumni"]
        E["Ambil kebijakan participants aktif"]
    end

    subgraph SISTEM["Sistem"]
        F["Simpan kebijakan; nonaktifkan kebijakan participants lain"]
        G["Audit CREATE/UPDATE_RETENTION_POLICY"]
        H["cutoff = now - retention_years"]
        I["Pilih peserta: semua enrollment selesai+lulus dan tanggal_selesai < cutoff"]
        J{"action?"}
        K["arsipkan: archived_at"]
        L["cold_storage: archived_at + tier cold"]
        M["hapus_lembut: deleted_at"]
        N["Audit RETENTION_ARCHIVE + jumlah processed"]
        O["restore + archived_at NULL + tier hot"]
        P["Audit RESTORE_PARTICIPANT"]
    end

    S --> A --> B --> F
    F -->|valid| G --> Z
    B -->|invalid| Z1
    D --> E --> H --> I --> J
    J -->|arsipkan| K --> N
    J -->|cold_storage| L --> N
    J -->|hapus_lembut| M --> N
    N --> Z
    A --> C --> O --> P --> Z
    C -->|tidak ada| Z2
```

**Langkah teknis:** `withoutOverlapping()` mencegah dua eksekusi; filter `whereDoesntHave`
memastikan peserta dengan satu enrollment belum selesai tidak tersentuh; eksekusi per 200 baris
agar transaksi SQLite pendek.

---

## 19. UC-DASH-01 — Lihat Dashboard

```mermaid
flowchart TD
    subgraph PENGGUNA["Staf Arsip / Admin"]
        S((Mulai))
        A["Buka /dashboard"]
        Z((Selesai))
        Z1((Gagal: redirect login))
    end

    subgraph SISTEM["Sistem"]
        C{"Sesi valid dan akun aktif?"}
        D["Hitung Participant::count()"]
        E["Hitung Batch::count()"]
        F["Hitung Certificate status aktif"]
        G["Hitung CertificateReissue status diajukan"]
        H["Render kartu statistik + tautan modul"]
    end

    S --> A --> C
    C -->|Tidak| Z1
    C -->|Ya| D --> E --> F --> G --> H --> Z
```

**Langkah teknis:** empat query agregat dijalankan per permintaan tanpa cache; angka `0` harus
tetap merender halaman, bukan empty state global.
