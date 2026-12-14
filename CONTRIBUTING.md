# Panduan Kontribusi e-ARSIP

Dokumen ini adalah acuan kerja tim e-ARSIP. Tujuannya agar perubahan kode mudah direview, tidak saling menimpa, dan `main` selalu stabil.

## 0. Mulai dari Sini (Salman)

Baca berurutan sebelum menyentuh kode:

1. `docs/audit-kesesuaian-tugas.md` — apa yang dinilai (FR-01..FR-06), status tiap FR, dan temuan audit.
2. `docs/rencana-implementasi-tugas.md` — pembagian tugas dan langkah minimal yang sesuai tugas.
3. `docs/prd/PRD_e-ARSIP.md` — perilaku aplikasi; Lampiran C memetakan FR tugas ke KF.
4. `README.md` — cara menjalankan aplikasi.

**Lingkup tugas saat ini: hanya FR-01 sampai FR-06.** Jangan menambah fitur yang tidak
menunjuk salah satu FR tersebut. Rencana 9 tahap di `docs/rencana-implementasi-materi.md`
berstatus **Superseded untuk lingkup tugas** — jangan dikerjakan untuk penilaian.

**Tugas Salman saat ini:**

- **Tahap A** — kumpulkan bukti FR-01, FR-03, FR-05, FR-06 (test + tangkapan layar).
- **Tahap D** — jalankan 12 skenario UAT dan tulis `docs/bukti-tugas.md`.

Detail langkah dan kriteria terima ada di `docs/rencana-implementasi-tugas.md`.

## 1. Prinsip Utama

1. `main` adalah branch stabil. **Jangan push langsung ke `main`.**
2. Satu branch = satu tiket/fitur.
3. Semua perubahan masuk melalui Pull Request (PR).
4. PR harus lulus CI dan mendapat minimal satu approval.
5. Perubahan kecil lebih mudah direview daripada PR besar.
6. Jangan commit `.env`, database SQLite, `vendor`, `node_modules`, atau berkas build.
7. Jangan mengedit migrasi yang sudah pernah dijalankan.
8. Jangan menambah tabel, route, atau fitur yang tidak menunjuk FR-01..FR-06 pada dokumen tugas.
9. Setiap perubahan perilaku wajib memperbarui dokumen terkait di `docs/prd/`.

## 2. Setup Awal untuk Anggota Baru

Setelah menerima undangan collaborator:

```bash
git clone https://github.com/HansNura/arsip.git
cd arsip

composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed

npm install --include=dev
npm run build

php artisan test
php artisan serve
```

Buka `http://localhost:8000`.

**Windows (PowerShell), ganti perintah `touch`:**

```powershell
New-Item database/database.sqlite -ItemType File -Force
```

> **Penting:** `php artisan test` memerlukan `.env` yang berisi `APP_KEY`. Jika muncul
> `MissingAppKeyException`, jalankan `cp .env.example .env` lalu `php artisan key:generate`.
> File `database/database.sqlite` juga harus ada sebelum `php artisan migrate`.
> `.env` dan database **tidak boleh** di-commit.

Akun demo lokal:

| Peran | Email | Kata sandi |
| --- | --- | --- |
| Admin | `admin@arsip.test` | `password` |
| Staf Arsip | `staf@arsip.test` | `password` |

Jika `npm run build` gagal karena `vite: command not found`, jalankan:

```bash
npm install --include=dev
```

## 3. Alur Kerja Harian

### Mulai dari main terbaru

```bash
git switch main
git pull origin main
```

### Buat branch fitur

```bash
git switch -c feature/arsip-004-crud-angkatan
```

Contoh penamaan:

- `feature/arsip-004-crud-angkatan`
- `feature/arsip-005-data-peserta`
- `fix/login-redirect`
- `chore/update-readme`
- `test/verifikasi-publik`

### Kerjakan perubahan

```bash
php artisan test
composer ci
npm run build
```

### Commit

```bash
git add -A
git commit -m "feat(angkatan): tambah CRUD program dan batch"
```

Gunakan pesan commit yang menjelaskan **apa** dan **mengapa**, bukan sekadar "update".

### Push

```bash
git push -u origin feature/arsip-004-crud-angkatan
```

### Buat Pull Request

Buka tautan yang muncul di terminal, atau:

```bash
gh pr create --fill
```

Isi PR:
- ringkasan perubahan,
- tiket terkait (`Closes #12`),
- cara menguji,
- screenshot jika ada perubahan UI.

### Review

- Minta review dari rekan tim.
- CI wajib hijau: **Lint & Test** dan **Build assets**.
- Selesaikan semua komentar.
- Setelah disetujui, gunakan **Squash and merge**.
- Hapus branch setelah merge.

## 4. Konvensi Commit

Gunakan pola Conventional Commits:

```text
feat: fitur baru
fix: perbaikan bug
refactor: perubahan struktur tanpa mengubah perilaku
test: menambah atau memperbaiki test
docs: dokumentasi
chore: tooling, dependency, konfigurasi
style: format kode
```

Contoh:

```text
feat(peserta): tambah pencarian berdasarkan NIK dan tahun
fix(auth): tolak login akun nonaktif
test(verifikasi): tambah kasus sertifikat dibatalkan
docs(erd): perbarui relasi certificate_reissues
```

## 5. Aturan Migrasi dan Database

- Migrasi yang sudah pernah dijalankan **tidak boleh diedit**.
- Perubahan skema harus berupa migrasi baru.
- Setelah `git pull`, jalankan:
  ```bash
  php artisan migrate
  ```
- Jika mengubah skema, perbarui juga:
  - `docs/prd/DATABASE_DESIGN_ERD.md` — kamus data dan DDL.
  - `docs/prd/PRD_e-ARSIP.md` — bila perilaku atau status berubah.
  - `docs/erd.md` dan `docs/erd.dbml` — draf lama; sinkronkan bila masih dipakai.
- Koordinasikan perubahan tabel dengan rekan tim sebelum merge.
- Untuk reset lokal:
  ```bash
  php artisan migrate:fresh --seed
  ```
  Jangan jalankan perintah ini di production.

## 6. Sinkronisasi dan Konflik

Sebelum membuka PR, pastikan branch Anda berisi `main` terbaru:

```bash
git switch main
git pull origin main
git switch feature/nama-fitur
git merge main
```

Jika ada konflik:

1. Buka file yang bertanda konflik.
2. Selesaikan konflik secara manual.
3. Jalankan test.
4. `git add -A`
5. `git commit`
6. `git push`

Jangan menyelesaikan konflik dengan menghapus perubahan rekan tim secara sembarangan.

## 7. Review dan Merge

- Reviewer memeriksa: kebenaran logika, keamanan, dampak migrasi, test, dan UI.
- Penulis PR tidak boleh approve PR sendiri.
- Gunakan **Squash and merge** agar riwayat `main` rapi.
- Setelah merge, hapus branch fitur.
- Jika perlu memperbaiki setelah review, push commit tambahan ke branch yang sama.

### 7.1 Branch Protection `main`

Branch `main` dilindungi dengan aturan:

- Wajib Pull Request sebelum merge.
- Wajib status check **Lint & Test** dan **Build assets** hijau.
- Minimal 1 approval dari anggota tim lain.
- Approval lama dibatalkan jika ada push baru.
- Force push dan penghapusan branch `main` dilarang.

Admin memiliki kemampuan bypass untuk keadaan darurat. Gunakan hanya jika benar-benar diperlukan dan catat alasannya di PR.

## 8. Keamanan dan Data

- Jangan pernah commit `.env` atau kredensial.
- Jangan menampilkan NIK, alamat, email, atau kontak pada halaman publik.
- Gunakan data dummy untuk test dan screenshot.
- Laporkan potensi celah keamanan secara privat, bukan di issue publik.
- Password harus selalu di-hash; jangan menyimpan password mentah.

## 9. CI dan Kualitas Kode

Pipeline GitHub Actions menjalankan:

- `Lint & Test`: Laravel Pint dan PHPUnit.
- `Build assets`: `npm ci` dan `npm run build`.

Sebelum push, jalankan lokal:

```bash
composer ci
npm run build
```

Perintah lain:

```bash
composer lint       # memperbaiki format otomatis
composer test       # menjalankan test
```

## 10. Troubleshooting

| Masalah | Solusi |
| --- | --- |
| `Vite manifest not found` | `npm install --include=dev && npm run build` |
| `vite: command not found` | `NODE_ENV=production` membuat devDependencies terlewat; gunakan `--include=dev` |
| `no such table` | `php artisan migrate` |
| `419 Page Expired` | Refresh halaman atau ulangi submit formulir |
| `403 Forbidden` | Cek peran akun dan middleware `role` |
| `Your branch is behind` | `git pull origin main` lalu merge ke branch fitur |
| Konflik merge | Selesaikan manual, test, lalu commit |
| `Permission denied (publickey)` | Pastikan sudah menerima undangan dan SSH key terdaftar |
| `MissingAppKeyException` | `.env` belum ada atau `APP_KEY` kosong: `cp .env.example .env` lalu `php artisan key:generate` |
| `Database file at path ... does not exist` | Buat `database/database.sqlite`, lalu `php artisan migrate` |
| Semua test gagal serentak | Biasanya `.env`/`APP_KEY` hilang, bukan bug kode. Cek pesan `MissingAppKeyException` |
| Test gagal | Jalankan `composer ci`, baca pesan error, perbaiki sebelum push |

## 11. Peran dan Pembagian Tugas

| Anggota | Fokus tetap | Tugas pada tahap ini |
| --- | --- | --- |
| **Helgi Nur Allamsyah (Hans)** | Core, autentikasi, sertifikasi, migrasi, service domain, deployment | **Tahap B** (FR-04) selesai; review semua UI Salman |
| **Salman Alfaridzi** | Data peserta, pencarian, pelaporan, retensi, verifikasi publik, dokumentasi | **Tahap A** (bukti FR-01/03/05/06) dan **Tahap D** (UAT + `docs/bukti-tugas.md`) |

**Aturan review silang:**

- Hans mereview setiap PR yang mengubah Blade/UI.
- Salman mereview setiap PR yang mengubah migration, model, atau service.
- PR yang menyentuh otorisasi direview berdua.

Semua anggota tetap boleh mengerjakan tiket lain selama dikoordinasikan.

## 12. Referensi Internal

**Wajib dibaca untuk tugas:**

- `docs/audit-kesesuaian-tugas.md` — audit FR-01..FR-06 dan keputusan yang sudah diambil.
- `docs/rencana-implementasi-tugas.md` — rencana minimal, pembagian tugas, checklist rilis.
- `docs/prd/README.md` — indeks spesifikasi (PRD, use case, data, deployment).
- `docs/prd/PRD_e-ARSIP.md` — perilaku aplikasi; Lampiran C memetakan FR tugas ke KF.

**Referensi pendukung:**

- `README.md` — cara menjalankan aplikasi dan daftar halaman.
- `docs/analisis-materi-5-8.md` — teori kearsipan; **bukan** daftar pekerjaan.
- `docs/uat.md` — skenario UAT dan checklist keamanan.
- `docs/laporan-adpl.md` — draft laporan analisa dan desain.
- `docs/tutor-salman.md` — tutorial Git langkah demi langkah.
- `Rencana Kerja Tim Projek.xlsx` — backlog dan roadmap.

**Jangan dijadikan acuan pekerjaan tugas:**

- `docs/rencana-implementasi-materi.md` — berstatus *Superseded untuk lingkup tugas*; hanya backlog pengembangan.

## 13. Checklist Salman per Sesi

Jalankan berurutan sebelum dan sesudah bekerja:

- [ ] `git switch main` lalu `git pull origin main`.
- [ ] `composer install` bila `vendor/` belum ada.
- [ ] `cp .env.example .env` + `php artisan key:generate` bila `.env` belum ada.
- [ ] Pastikan `database/database.sqlite` ada, lalu `php artisan migrate`.
- [ ] `php artisan test` — harus **96 test lulus**. Jika semua gagal, cek `.env`/`APP_KEY`.
- [ ] Buat branch: `docs/bukti-tugas` atau `test/uat-fr-01-06`.
- [ ] Kerjakan **satu tahap** saja (A atau D), jangan campur.
- [ ] Setelah selesai: `composer ci` dan `npm run build`.
- [ ] Commit dengan Conventional Commits, push, lalu buat PR.
- [ ] Isi PR: FR yang dibuktikan, langkah uji, dan tangkapan layar.

**Aturan penting untuk Salman:**

1. Jangan mengubah test lama agar kode lolos. Perbaiki kode atau diskusikan dulu.
2. Jangan menambah tabel/route baru tanpa FR yang menunjuk.
3. Setiap tangkapan layar gunakan data dummy, bukan data pribadi nyata.
4. Kalau ragu apakah sebuah pekerjaan masih dalam lingkup, baca
   `docs/audit-kesesuaian-tugas.md` §4 lebih dulu.
