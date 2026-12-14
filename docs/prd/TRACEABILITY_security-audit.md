# Traceability — Audit Keamanan & Verifikasi Runtime

| Metadata | Keterangan |
| :--- | :--- |
| **Versi Dokumen** | 1.0 |
| **Status** | Conditionally Approved |
| **Dokumen Induk** | [`PRD_e-ARSIP.md`](PRD_e-ARSIP.md) v1.1 |
| **Pemicu** | Permintaan pemilik produk: "pastikan semuanya aman dan berjalan baik" |
| **Tanggal** | 2026-12-14 |
| **Basis** | Tiga audit paralel (kualitas kode, keamanan read-only, runtime/database) + verifikasi manual penulis |
| **Changelog v1.0** | Terbit awal: 9 temuan keamanan, 8 hardening, status per temuan, bukti eksekusi |

## 1. Keputusan Arsitektur

| Keputusan | Pilihan | Alasan | Dampak |
| :--- | :--- | :--- | :--- |
| Patch dependensi | `composer update` 9 paket (+ turunannya, 41 paket) | `composer audit --locked` melaporkan 46 advisory, 3 HIGH, termasuk `CVE-2026-142634` (mass-assignment bypass) dan `CVE-2026-142635` (TrustProxies IP spoofing) | `laravel/framework` 12.70.0 → 12.77.0; audit bersih |
| Audit mutasi operasional | Tambahkan `AuditLogger` di `TrainingController` | Nilai dan kelulusan adalah dasar penerbitan sertifikat; tanpa audit, sengketa tidak dapat ditelusuri | 9 aksi baru: `CREATE/UPDATE/ARCHIVE_PROGRAM`, `CREATE/UPDATE/ARCHIVE_BATCH`, `CREATE_ENROLLMENT`, `CREATE_SESSION`, `UPDATE_ATTENDANCE`, `UPDATE_SCORE` |
| Verifikasi hash PDF | Cek `sha256` saat unduh | `file_hash` disimpan tetapi tidak pernah dipakai; klaim README tidak punya penopang | 200 bila cocok, 409 + audit `HASH_MISMATCH` bila beda |
| `X-Request-Id` | Potong ke 64 karakter | Header klien tanpa batas; kolom `VARCHAR(64)` akan melempar `QueryException` di engine ber-penegakan panjang | `AuditLogger` aman untuk input berlebih |
| Perubahan otorisasi | **Tidak dilakukan** | Bertentangan dengan test yang mengunci perilaku saat ini dan dengan keputusan bisnis yang belum dijawab (§7.8-6, -7) | Menunggu keputusan pemilik produk |
| Provisioning lokal | Buat `.env`, `APP_KEY`, `database/database.sqlite`, migrate + seed | Working copy tidak dapat dijalankan sama sekali tanpa `APP_KEY` | Aplikasi lokal berjalan; file tetap gitignored |

## 2. Matriks Temuan

Status: **Selesai** = diperbaiki di kode, **Terbuka** = menunggu keputusan, **Sebagian** = sebagian
ditutup.

| ID | Tingkat | Temuan | Status | Tindakan / Lokasi |
| :--- | :--- | :--- | :--- | :--- |
| F-01 | Tinggi | Route template sertifikat terbuka untuk `staf_arsip` | **Terbuka** | Menunggu §7.8-6. Test `staf can open certificate template page` mengunci perilaku sekarang; mengubahnya adalah keputusan produk |
| F-02 | Tinggi | Admin dapat reset kata sandi staf → maker-checker dapat dilewati | **Terbuka** | Menunggu §7.8-7. Butuh alur reset via email/token + invalidasi sesi |
| F-03 | Tinggi | Mutasi inti tidak diaudit | **Selesai** | `TrainingController` — 9 aksi audit; test ditambahkan. Sisa: reset sandi pengguna lain (F-02) |
| F-04 | Tinggi | 46 advisory, 3 HIGH pada lockfile | **Selesai** | `composer update`; `composer audit --locked` → "No security vulnerability advisories found" |
| F-05 | Sedang | `file_hash` tidak diverifikasi | **Selesai** | `AdminCertificateController@download` + test `download rejects pdf that does not match recorded hash` |
| F-06 | Sedang | Penomoran sekuensial → enumerasi nama alumni | **Terbuka** | Menunggu keputusan produk (CAPTCHA/token/nomor acak); throttle per IP sudah ada |
| F-07 | Rendah | Wildcard `%`/`_` tidak di-escape pada `LIKE` | **Terbuka** | §7.8-12; bukan injeksi, hanya semantik pencarian |
| F-08 | Sedang | Trigger append-only hanya SQLite; `request_id` tanpa batas; kegagalan audit tidak ditangani | **Sebagian** | `request_id` dipotong 64. Trigger per-engine & fail-closed menunggu §7.8-13 |
| F-09 | Rendah | Kebijakan kata sandi 8 vs 12; tidak ada lockout per akun | **Terbuka** | §7.8-5 |
| H-01 | Sedang | Tidak ada CSP | **Terbuka** | Perlu keputusan soal Google Fonts CDN |
| H-02 | Sedang | `SESSION_SECURE_COOKIE` tidak dipaksa | **Terbuka** | Wajib `true` di produksi; tidak dipaksa di kode agar dev HTTP tetap jalan |
| H-03 | Sedang | Tidak ada trusted proxy / forceScheme | **Terbuka** | Langkah deploy; `DEPLOYMENT_GUIDE.md` §3.4 |
| H-04 | Rendah | `.env.example` `APP_DEBUG=true` | **Terbuka** | Risiko hanya bila disalin ke produksi |
| H-05 | Rendah | Ganti sandi tidak memutus sesi lain | **Terbuka** | Kandidat Sprint 1 |
| H-06 | Rendah | `$fillable` memuat kolom sensitif | **Terbuka** | Aman selama semua pemanggilan memakai array tervalidasi |
| H-07 | Rendah | Tidak ada `password.confirm` pada aksi sensitif | **Terbuka** | Memperkuat F-02 |
| H-08 | Rendah | Retensi `verification_logs` belum ditetapkan | **Terbuka** | §7.8-8 |

**Temuan yang tidak ditemukan** (dinyatakan agar tidak dianggap terlewat): SQL injection, IDOR
lintas-pemilik, mass assignment yang dapat dieksploitasi dari request mentah, upload tidak aman,
kebocoran kolom pribadi pada verifikasi publik, dan route tulis tanpa `auth`.

## 3. Temuan yang Sengaja Tidak Diadopsi

| Temuan | Alasan tidak diubah |
| :--- | :--- |
| F-01 (template admin-only) | Ada test eksplisit `staf can open certificate template page`. Mengubah route tanpa keputusan pemilik produk berarti mengubah perilaku yang sengaja diuji. |
| F-02 (hapus reset sandi oleh admin) | Menghapus kemampuan tanpa menyediakan alur reset pengganti akan membuat admin tidak dapat membantu staf yang terkunci. Butuh desain alur, bukan patch satu baris. |
| F-06 (nomor acak) | Mengubah format nomor berdampak pada sertifikat yang sudah tercetak dan pada `CertificateNumberGenerator`/seeder. Harus keputusan produk. |
| H-01 (CSP) | Menambah CSP tanpa memindahkan font dari Google CDN akan memblokir tampilan. |
| H-02 (`SESSION_SECURE_COOKIE=true` di kode) | Akan mematikan login pada dev HTTP. Cukup diwajibkan di `.env` produksi. |

## 4. Pekerjaan Tersisa

1. Jawab §7.8-5, -6, -7, -8, -12, -13, lalu tutup F-01, F-02, F-06, F-07, F-09.
2. Tangani `QueryException` pada penerbitan massal (PRD Lampiran A butir 4).
3. Perbaiki restore peserta lewat pendaftaran agar `archived_at`/`storage_tier` dikosongkan.
4. Tambahkan `password.confirm` + invalidasi sesi pada aksi sensitif (H-05, H-07).
5. Migrasi trigger append-only ke engine produksi bila §7.8-13 beralih dari SQLite.

## 5. Verifikasi yang Dijalankan

| Pemeriksaan | Perintah | Hasil |
| :--- | :--- | :--- |
| Linter | `composer lint:check` | PASS — 122 file, 0 gagal |
| Test | `php artisan test` | **92 test, 400 assertion, 0 gagal** (7,1 dtk) |
| Build aset | `npm run build` | PASS — 58 modul, 981 ms |
| Audit dependensi | `composer audit --locked` | exit 0, tidak ada advisory |
| Migrasi segar + seed | scratch SQLite | 23 migrasi, `UserSeeder`, `DemoDataSeeder` — DONE |
| Invariant database | 9 guard di scratch | 9 PASS, 0 pelanggaran (sertifikat aktif ganda, audit append-only, enrollment ganda, email case-insensitive) |
| Health check | `GET /up` | 200 |
| Landing / login | `GET /`, `GET /login` | 200 (29.997 B, 12.737 B) |
| Verifikasi nomor | `GET /verify?nomor=PEL/2026/0001` | 200; tampil "Budi Santoso"; **tidak** memuat NIK/email |
| API verifikasi | `GET /api/verify?nomor=...` | 200; `{"hasil":"valid", ...}` hanya kolom aman |
| Proteksi dashboard | `GET /dashboard` tanpa sesi | 302 → `/login` |
| RBAC staf | login staf → `/admin/users`, `/admin/retention` | 403 |
| RBAC staf (izin) | login staf → `/admin/certificates` | 200 |
| Audit login | login admin dan staf | 2 baris `LOGIN` di `audit_logs` |
| Log verifikasi | 5 request verifikasi | 5 baris `verification_logs` |
| Header keamanan | `GET /` dan `/api/verify` | `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, `X-Permitted-Cross-Domain-Policies` ada |
| Server dev | `php artisan serve` | dihentikan setelah pengujian; port tidak tertinggal |

**Yang belum diuji dan tidak diklaim:** uji beban, uji tembus (penetration test), HTTPS/HSTS nyata,
CSP, trusted proxy, backup/restore drill, dan browser matrix. Semua ini tetap menjadi blocker
go-live sesuai `PRD_e-ARSIP.md` §7.5–§7.8.
