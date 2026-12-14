# Use Case Diagram — e-ARSIP

| Metadata | Keterangan |
| :--- | :--- |
| **Versi Dokumen** | 1.0 |
| **Status** | Conditionally Approved (mengikuti `PRD_e-ARSIP.md` §7.8) |
| **Dokumen Induk** | [`PRD_e-ARSIP.md`](PRD_e-ARSIP.md) — §3.2 RBAC, §4.1 katalog KF |
| **Tanggal Efektif** | 2026-12-14 |
| **Changelog v1.0** | Terbit awal: 3 batas aktor, 19 use case, aturan `include`/`extend`, pemetaan aktor ke peran |

## 1. Aktor dan Pemetaan Peran

| Aktor | Sumber identitas | Peran pada `users.role` | Jumlah use case |
| :--- | :--- | :--- | :---: |
| **Publik** | Tanpa akun (guest) | — (tidak ada baris pengguna) | 1 |
| **Staf Arsip** | Sesi login | `staf_arsip` | 15 |
| **Admin** | Sesi login | `admin` | 19 |

- Peran pada `UserSeeder` berjumlah **2**: `admin` dan `staf_arsip` (enum `App\Enums\UserRole`).
- Aktor pada dokumen ini berjumlah **3** karena `Publik` adalah aktor tanpa akun. Ini perbedaan
  yang **disengaja**, bukan cacat: `Publik` tidak boleh muncul di tabel `users`, sehingga tidak
  dapat menjadi peran. Matriks RBAC pada PRD §3.2 memuat kolom `Publik` agar jumlah aktor di
  diagram dan jumlah kolom di matriks tetap sama.
- **Admin mewarisi seluruh use case Staf Arsip.** Pewarisan dinyatakan dengan generalisasi pada
  diagram Admin; tidak digambar ulang satu per satu agar batas wewenang tetap terbaca.
- Tidak ada peran `super admin`, `auditor`, atau `pimpinan`. Jika peran baru ditambahkan, dokumen
  ini, PRD §3.2, dan seeder wajib diubah bersamaan.

## 2. Batas Aktor: Publik

```mermaid
flowchart LR
    PUB((Publik))

    subgraph SYS1["e-ARSIP — batas publik (tanpa login)"]
        VRF01([UC-VRF-01<br/>Verifikasi Sertifikat])
        HOME([Landing Page])
    end

    PUB --> VRF01
    PUB --> HOME
```

**Notasi dan aturan.**

- `UC-VRF-01` mencakup tiga jalur yang berbagi logika hasil yang sama: form nomor, token QR, dan
  API JSON (KF-VRF-01, KF-VRF-02, KF-VRF-03).
- `UC-VRF-01` **meng-`include`** pencatatan `verification_logs` (KF-VRF-04) pada setiap jalur,
  termasuk saat hasilnya `tidak_ditemukan`. Tidak ada jalur yang boleh melewati pencatatan.
- `Landing Page` bukan requirement katalog; ditampilkan sebagai konteks, bukan use case yang
  dispesifikasikan.
- `Publik` tidak dapat memicu penerbitan, unduhan, atau perubahan data apa pun. Seluruh route tulis
  berada di grup `auth`.
- Batas keamanan: halaman hanya membaca view `v_public_certificate`, sehingga NIK, alamat, email,
  dan telepon tidak pernah masuk ke lapisan tampilan.

## 3. Batas Aktor: Staf Arsip

```mermaid
flowchart LR
    STAF((Staf Arsip))

    subgraph SYS2["e-ARSIP — batas operasional (role: staf_arsip)"]
        AUTH01([UC-AUTH-01<br/>Login / Logout])
        AUTH02([UC-AUTH-02<br/>Ubah Kata Sandi])
        DASH01([UC-DASH-01<br/>Lihat Dashboard])
        PRG01([UC-PRG-01<br/>Kelola Program])
        BTC01([UC-BTC-01<br/>Kelola Angkatan & Pertemuan])
        PES01([UC-PES-01<br/>Pendaftaran Peserta])
        PES02([UC-PES-02<br/>Pencarian Peserta])
        ABS01([UC-ABS-01<br/>Catat Absensi])
        NIL01([UC-NIL-01<br/>Input Nilai & Kelulusan])
        SERT01([UC-SERT-01<br/>Terbitkan Sertifikat])
        SERT02([UC-SERT-02<br/>Terbitkan Massal])
        SERT04([UC-SERT-04<br/>Unduh Sertifikat])
        RIL01([UC-RIL-01<br/>Penerbitan Ulang])
        RPT01([UC-RPT-01<br/>Rekap & Ekspor Kelulusan])
        VRF01([UC-VRF-01<br/>Verifikasi Sertifikat])
    end

    STAF --> AUTH01
    STAF --> DASH01
    STAF --> PRG01
    STAF --> BTC01
    STAF --> PES01
    STAF --> PES02
    STAF --> ABS01
    STAF --> NIL01
    STAF --> SERT01
    STAF --> SERT02
    STAF --> SERT04
    STAF --> RIL01
    STAF --> RPT01
    STAF --> VRF01
    AUTH01 -.-> AUTH02

    DASH01 -.->|include| AUTH01
    PRG01 -.->|include| AUTH01
    BTC01 -.->|include| AUTH01
    PES01 -.->|include| AUTH01
    PES02 -.->|include| AUTH01
    ABS01 -.->|include| AUTH01
    NIL01 -.->|include| AUTH01
    SERT01 -.->|include| AUTH01
    SERT02 -.->|include| AUTH01
    SERT04 -.->|include| AUTH01
    RIL01 -.->|include| AUTH01
    RPT01 -.->|include| AUTH01
```

**Notasi dan aturan.**

- Garis `-.->|include|` berarti use case tujuan **selalu** dijalankan: setiap akses backoffice
  melewati `UC-AUTH-01`. Middleware `auth` dan `EnsureUserIsActive` menegakkan ini.
- `UC-SERT-04` (Unduh) **meng-`extend`** `UC-SERT-01`: unduhan hanya mungkin setelah sertifikat
  ada, tetapi tidak selalu dijalankan saat penerbitan.
- `UC-SERT-02` (massal) **meng-`include`** `UC-SERT-01`: penerbitan massal memanggil logika
  penerbitan tunggal per enrollment, sehingga aturan kelulusan dan satu-sertifikat-aktif berlaku
  identik.
- `UC-RIL-01` **meng-`include`** `UC-SERT-01` pada langkah pemrosesan sertifikat pengganti. Karena
  itu larangan "sudah punya sertifikat aktif" harus dinonaktifkan dengan urutan status yang benar:
  sertifikat lama menjadi `diganti` lebih dulu (lihat `PRD_e-ARSIP.md` §5.2-4).
- `UC-BTC-01` mencakup dua KF: KF-BTC-01 (angkatan) dan KF-BTC-02 (pertemuan).
- `UC-RIL-01` untuk staf **hanya** mencakup pengajuan dan pemrosesan. Aksi **setuju/tolak** tidak
  muncul di batas ini; aksi itu ada di batas Admin dan dispesifikasikan sebagai jalur alternatif
  pada `USE_CASE_SPECIFICATIONS.md` UC-RIL-01 dengan aktor pendukung Admin.
- Staf **tidak** memiliki `UC-ADM-01`, `UC-RET-01`, dan `UC-SERT-03` pada target spec. Kondisi
  implementasi saat ini membuka `UC-SERT-03` untuk staf; itu dicatat sebagai defect di PRD §7.8-6.

## 4. Batas Aktor: Admin

```mermaid
flowchart LR
    ADM((Admin))
    STAF((Staf Arsip))

    ADM -->|generalisasi| STAF

    subgraph SYS3["e-ARSIP — batas administratif (role: admin)"]
        ADM01([UC-ADM-01<br/>Kelola Pengguna])
        RET01([UC-RET-01<br/>Retensi & Pemulihan])
        SERT03([UC-SERT-03<br/>Kelola Template Sertifikat])
        RIL01([UC-RIL-01<br/>Penerbitan Ulang])
        RIL02([UC-RIL-02<br/>Setujui / Tolak Reissue])
    end

    ADM --> ADM01
    ADM --> RET01
    ADM --> SERT03
    ADM --> RIL01
    ADM --> RIL02
```

**Notasi dan aturan.**

- Panah `ADM -->|generalisasi| STAF` berarti Admin dapat menjalankan seluruh use case Staf Arsip.
  Use case warisan tidak digambar ulang pada batas ini.
- `UC-RIL-02` **meng-`extend`** `UC-RIL-01`: keputusan hanya mungkin setelah permohonan dibuat,
  dan hanya oleh peran `admin`.
- `UC-RIL-02` memiliki aturan penjaga yang tidak dapat dinyatakan sebagai panah: **penyetuju tidak
  boleh sama dengan pengaju**. Aturan ini ditegakkan `CertificateReissueService` dan diuji pada
  `tests/Feature/CertificateReissueTest.php`.
- `UC-RET-01` meng-`include` penulisan `audit_logs` untuk setiap perubahan kebijakan dan pemulihan.
- `UC-SERT-03` pada target spec **hanya** milik Admin. Implementasi saat ini mengizinkan staf;
  lihat PRD §7.8-6.
- Risiko yang belum tertutup: Admin dapat mengubah kata sandi akun staf (jalur `UC-ADM-01`),
  sehingga generalisasi ini berpotensi membatalkan penjagaan pada `UC-RIL-02`. Mitigasi wajib
  ditetapkan pada PRD §7.8-7.

## 5. Ringkasan Use Case

| Kode UC | Nama | Aktor Utama | Aktor Pendukung | KF Terkait |
| :--- | :--- | :--- | :--- | :--- |
| UC-AUTH-01 | Login / Logout | Staf Arsip, Admin | — | KF-AUTH-01, KF-AUTH-03 |
| UC-AUTH-02 | Ubah Kata Sandi | Staf Arsip, Admin | — | KF-AUTH-02 |
| UC-ADM-01 | Kelola Pengguna | Admin | — | KF-ADM-01, KF-ADM-02 |
| UC-PRG-01 | Kelola Program | Staf Arsip, Admin | — | KF-PRG-01 |
| UC-BTC-01 | Kelola Angkatan & Pertemuan | Staf Arsip, Admin | — | KF-BTC-01, KF-BTC-02 |
| UC-PES-01 | Pendaftaran Peserta | Staf Arsip, Admin | — | KF-PES-01 |
| UC-PES-02 | Pencarian Peserta | Staf Arsip, Admin | — | KF-PES-02 |
| UC-ABS-01 | Catat Absensi | Staf Arsip, Admin | — | KF-ABS-01 |
| UC-NIL-01 | Input Nilai & Kelulusan | Staf Arsip, Admin | — | KF-NIL-01 |
| UC-SERT-01 | Terbitkan Sertifikat | Staf Arsip, Admin | Sistem PDF/QR | KF-SERT-01, KF-SERT-03, KF-SERT-04, KF-SERT-05 |
| UC-SERT-02 | Terbitkan Massal | Staf Arsip, Admin | UC-SERT-01 | KF-SERT-02 |
| UC-SERT-03 | Kelola Template Sertifikat | Admin | — | KF-SERT-07 |
| UC-SERT-04 | Unduh Sertifikat | Staf Arsip, Admin | — | KF-SERT-06 |
| UC-VRF-01 | Verifikasi Sertifikat | Publik | Staf Arsip, Admin (sebagai pengguna terautentikasi) | KF-VRF-01, KF-VRF-02, KF-VRF-03, KF-VRF-04 |
| UC-RIL-01 | Penerbitan Ulang | Staf Arsip, Admin | Admin (keputusan) | KF-RIL-01, KF-RIL-03 |
| UC-RIL-02 | Setujui / Tolak Reissue | Admin | — | KF-RIL-02 |
| UC-RPT-01 | Rekap & Ekspor Kelulusan | Staf Arsip, Admin | — | KF-RPT-01, KF-RPT-02 |
| UC-RET-01 | Retensi & Pemulihan | Admin | Scheduler | KF-RET-01, KF-RET-02, KF-RET-03 |
| UC-DASH-01 | Lihat Dashboard | Staf Arsip, Admin | — | KF-DASH-01 |

**Cakupan KF yang tidak memiliki use case tersendiri (disengaja):**

| KF | Alasan tidak berdiri sendiri | Ditempatkan pada |
| :--- | :--- | :--- |
| KF-AUD-01 | Audit adalah perilaku lintas use case, bukan tujuan pengguna | `include` pada UC-AUTH-01, UC-ADM-01, UC-SERT-01, UC-SERT-03, UC-RIL-01, UC-RIL-02, UC-RET-01, UC-RPT-01 |
| KF-AUD-02 | Sama; dijalankan server pada setiap verifikasi | `include` pada UC-VRF-01 |
| KF-SERT-03 | Alokasi nomor adalah langkah internal | `include` pada UC-SERT-01 |
| KF-SERT-05 | Pembuatan QR adalah langkah internal | `include` pada UC-SERT-01 |

Seluruh kode `UC-*` pada tabel ringkasan wajib memiliki satu tabel pada
[`USE_CASE_SPECIFICATIONS.md`](USE_CASE_SPECIFICATIONS.md) dan satu diagram pada
[`ACTIVITY_DIAGRAMS.md`](ACTIVITY_DIAGRAMS.md). Ketidakcocokan jumlah adalah cacat dokumen.
