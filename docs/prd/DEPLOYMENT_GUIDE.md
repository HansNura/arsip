# Deployment Guide — e-ARSIP

| Metadata | Keterangan |
| :--- | :--- |
| **Versi Dokumen** | 1.0 |
| **Status** | Conditionally Approved — bergantung pada `PRD_e-ARSIP.md` §7.8-2 (infrastruktur) dan §7.8-13 (mesin database) |
| **Dokumen Induk** | [`PRD_e-ARSIP.md`](PRD_e-ARSIP.md) — §7.2, §7.5, §7.6 |
| **Tanggal Efektif** | 2026-12-14 |
| **Changelog v1.0** | Terbit awal: audit server, topologi, env, urutan inisialisasi, health check, backup/restore. Menandai bahwa repositori **belum** memiliki Dockerfile/compose dan **belum** memiliki backup otomatis |

**Pernyataan jujur.** Repositori pada commit `b2a1a20` **tidak** memuat `Dockerfile`,
`docker-compose.yml`, konfigurasi Nginx, maupun skrip backup. Panduan ini karena itu berisi
(a) prosedur yang dapat dijalankan hari ini dengan PHP dan web server yang sudah ada, dan
(b) usulan berkas yang wajib dibuat pada ARSIP-021 agar prosedur dapat diulang. Bagian yang
merupakan usulan diberi label **usulan ARSIP-021** dan tidak boleh dianggap sudah ada.

---

## 1. Audit Server

Kapasitas server produksi **belum ditentukan** (PRD §7.8-2). Tabel di bawah adalah format yang
harus diisi sebelum go-live; kolom "Saat ini" sengaja kosong agar tidak ada angka karangan.

| Komponen | Kapasitas | Pemakaian Saat Ini | Kebutuhan Minimum Usulan | Status Kesiapan |
| :--- | :--- | :--- | :--- | :--- |
| CPU | belum diukur | — | 2 vCPU | Belum dinilai |
| RAM | belum diukur | — | 2 GB (PHP-FPM + Nginx; tanpa Chromium) | Belum dinilai |
| Disk | belum diukur | — | 20 GB; PDF ±150 KB × 1.000 sertifikat ≈ 150 MB | Belum dinilai |
| PHP | belum diukur | — | PHP 8.2+ dengan `pdo_sqlite`, `sqlite3`, `dom`, `xml`, `mbstring`, `zip`, `gd` | Belum dinilai |
| Composer | belum diukur | — | 2.x | Belum dinilai |
| Node.js | belum diukur | — | 20 LTS (hanya untuk build aset; tidak perlu di server bila aset dibangun di CI) | Belum dinilai |
| SQLite | belum diukur | — | 3.35+ (butuh `UPDATE ... RETURNING`) | **Wajib diverifikasi** |
| Web server | belum diukur | — | Nginx 1.24+ atau Apache 2.4+ | Belum dinilai |
| TLS | belum ada | — | Sertifikat dari CA; perpanjangan otomatis | **Blocker go-live** |
| Cron | belum ada | — | `schedule:run` setiap menit | **Blocker retensi** |
| Backup | belum ada | — | Lokasi di luar host + uji restore | **Blocker go-live** |

> **Batas SQLite yang harus disadari.** SQLite hanya mengizinkan **satu penulis** pada satu waktu.
> Penerbitan massal dan retensi berjalan sebagai penulis tunggal. Jika lembaga menargetkan lebih
> dari ±5 penulis bersamaan secara terus-menerus, atau beberapa instance aplikasi di belakang load
> balancer, engine harus diganti (PRD §7.8-13). Jangan menambah replika aplikasi tanpa mengganti
> engine.

---

## 2. Topologi

### 2.1 Topologi minimum (satu host) — direkomendasikan untuk Fase 1

```text
                 Internet
                    |
                    v
        +------------------------+
        |  Reverse proxy / TLS   |  Nginx (atau Caddy), port 80/443
        |  arsip.domain.go.id    |
        +-----------+------------+
                    |  FastCGI 127.0.0.1:9000
                    v
        +------------------------+
        |  PHP-FPM 8.2           |
        |  Laravel 12            |
        |  scheduler lewat cron  |
        +-----+------------+-----+
              |            |
              v            v
    +-----------------+  +---------------------------+
    | SQLite          |  | storage/app/private       |
    | database.sqlite |  | certificates/ templates/  |
    +-----------------+  +---------------------------+
              |            |
              +-----+------+
                    v
        +------------------------+
        |  Backup di luar host   |  object storage / host lain
        +------------------------+
```

- **Tidak ada worker antrean.** `QUEUE_CONNECTION=database` tetapi tidak ada job yang didorong.
  Worker baru diperlukan hanya bila penerbitan massal dipindah ke antrean (PRD §7.8-14).
- **Tidak ada Redis/Memcached.** `CACHE_STORE=database`, `SESSION_DRIVER=database`.
- **Berkas PDF tidak pernah dilayani langsung oleh Nginx.** Semua unduhan melewati route
  `admin.certificates.download` yang memeriksa sesi dan peran. Jangan menambahkan `location` yang
  mengekspos `storage/app/private`.

### 2.2 Topologi container — usulan ARSIP-021

Jika operasi menggunakan Docker (mis. Coolify), gunakan dua layanan dan satu volume. Berkas berikut
**belum ada** di repositori.

```text
+-------------------+        +----------------------------+
| web (nginx:1.27)  | -----> | app (php:8.2-fpm, custom)  |
| port 80/443       | fastcgi| Laravel + cron scheduler    |
+-------------------+        +-------------+--------------+
                                           |
                             +-------------+-------------+
                             | volume: arsip-data        |
                             | /var/www/html/database    |
                             | /var/www/html/storage     |
                             +---------------------------+
```

**Dockerfile (usulan ARSIP-021)**

```dockerfile
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist
COPY . .
RUN composer dump-autoload --optimize --no-dev

FROM node:20-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --include=dev
COPY resources ./resources
COPY vite.config.js ./
COPY public ./public
RUN npm run build

FROM php:8.2-fpm-bookworm AS app
RUN apt-get update \
 && apt-get install -y --no-install-recommends libsqlite3-dev libzip-dev libpng-dev libonig-dev \
 && docker-php-ext-install pdo_sqlite zip gd mbstring \
 && rm -rf /var/lib/apt/lists/*
WORKDIR /var/www/html
COPY --from=vendor /app /var/www/html
COPY --from=assets /app/public/build /var/www/html/public/build
RUN mkdir -p storage/app/private storage/framework/{cache,sessions,views} bootstrap/cache \
 && chown -R www-data:www-data storage bootstrap/cache database
USER www-data
CMD ["php-fpm"]
```

**Catatan Dockerfile.**

- `pdo_sqlite` wajib; tanpa itu aplikasi gagal pada koneksi pertama.
- `gd` dibutuhkan `endroid/qr-code` dan `maatwebsite/excel` untuk operasi gambar.
- Aset Vite dibangun di stage terpisah agar image akhir tidak memuat Node.js.
- **Jangan** menjalankan `php artisan migrate` di `CMD`; migrasi dijalankan sekali secara eksplisit
  (§4) agar dua replika tidak berlomba.

**Compose (usulan ARSIP-021)**

```yaml
services:
  app:
    build: .
    restart: unless-stopped
    volumes:
      - arsip-data:/var/www/html/database
      - arsip-storage:/var/www/html/storage
    environment:
      APP_ENV: production
      APP_DEBUG: "false"
      DB_CONNECTION: sqlite
      DB_DATABASE: /var/www/html/database/database.sqlite
      SESSION_DRIVER: database
      CACHE_STORE: database
      QUEUE_CONNECTION: database
      FILESYSTEM_DISK: local
      CERTIFICATE_DISK: local
    healthcheck:
      test: ["CMD", "php", "artisan", "about", "--only=environment"]
      interval: 30s
      timeout: 10s
      retries: 3

  web:
    image: nginx:1.27-alpine
    restart: unless-stopped
    depends_on:
      - app
    ports:
      - "8080:80"
    volumes:
      - ./docker/nginx.conf:/etc/nginx/conf.d/default.conf:ro
      - arsip-storage:/var/www/html/storage:ro
    healthcheck:
      test: ["CMD", "wget", "-qO-", "http://localhost/up"]
      interval: 30s
      timeout: 5s
      retries: 3

volumes:
  arsip-data:
  arsip-storage:
```

**Nginx (usulan ARSIP-021), `docker/nginx.conf`**

```nginx
server {
    listen 80;
    server_name _;
    root /var/www/html/public;
    index index.php;

    client_max_body_size 2m;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass app:9000;
        fastcgi_index index.php;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME /var/www/html/public$fastcgi_script_name;
    }

    location ~ /\.(?!well-known).* { deny all; }

    # Jangan pernah mengekspos berkas privat
    location ^~ /storage/ { deny all; }
}
```

**Scheduler di container.** Tambahkan satu layanan cron atau jalankan dari host:

```cron
* * * * * docker compose exec -T app php artisan schedule:run >> /dev/null 2>&1
```

---

## 3. Konfigurasi

### 3.1 Variabel environment

Sumber: `.env.example`. **Rahasia** berarti tidak boleh masuk repositori atau log.

| Variabel | Tujuan | Wajib | Rahasia | Nilai produksi |
| :--- | :--- | :---: | :---: | :--- |
| `APP_NAME` | Nama aplikasi | Ya | Tidak | `e-ARSIP` |
| `APP_ENV` | Lingkungan | Ya | Tidak | `production` |
| `APP_KEY` | Kunci enkripsi sesi/cookie | Ya | **Ya** | Hasil `php artisan key:generate` |
| `APP_DEBUG` | Detail error | Ya | Tidak | `false` |
| `APP_URL` | Basis URL | Ya | Tidak | `https://arsip.domain.go.id` |
| `APP_TIMEZONE` | Zona waktu | Ya | Tidak | `Asia/Jakarta` |
| `APP_LOCALE` | Bahasa | Tidak | Tidak | `id` |
| `APP_FALLBACK_LOCALE` | Bahasa cadangan | Tidak | Tidak | `en` |
| `BCRYPT_ROUNDS` | Biaya hash | Tidak | Tidak | `12` |
| `LOG_CHANNEL` | Kanal log | Tidak | Tidak | `stack` |
| `LOG_LEVEL` | Level log | Tidak | Tidak | `warning` (produksi) |
| `DB_CONNECTION` | Driver | Ya | Tidak | `sqlite` (atau `pgsql` bila §7.8-13 memutuskan) |
| `DB_DATABASE` | Path/DB | Ya | Tidak | `/var/www/html/database/database.sqlite` |
| `SESSION_DRIVER` | Penyimpanan sesi | Ya | Tidak | `database` |
| `SESSION_LIFETIME` | Menit sesi | Tidak | Tidak | `120` |
| `SESSION_ENCRYPT` | Enkripsi payload sesi | Tidak | Tidak | `true` (usulan) |
| `SESSION_SECURE_COOKIE` | Cookie hanya HTTPS | Ya | Tidak | `true` |
| `FILESYSTEM_DISK` | Disk default | Ya | Tidak | `local` |
| `QUEUE_CONNECTION` | Driver antrean | Tidak | Tidak | `database` |
| `CACHE_STORE` | Cache | Tidak | Tidak | `database` |
| `CERTIFICATE_DISK` | Disk PDF | Ya | Tidak | `local` |
| `CERTIFICATE_NUMBER_FORMAT` | Format nomor | Tidak | Tidak | `{prefix}/{tahun}/{urut:04d}` |
| `CERTIFICATE_NUMBER_MAX_ATTEMPTS` | Percobaan alokasi | Tidak | Tidak | `3` |
| `CERTIFICATE_SIGNATURE_PATH` | Tanda tangan cadangan | Tidak | Tidak | kosong bila memakai template |
| `CERTIFICATE_PENANDATANGAN_NAMA` | Nama penandatangan cadangan | Tidak | Tidak | kosong bila memakai template |
| `CERTIFICATE_PENANDATANGAN_JABATAN` | Jabatan cadangan | Tidak | Tidak | kosong bila memakai template |
| `MAIL_MAILER` | Pengiriman email | Tidak | Tidak | `log` (belum ada fitur email) |

**Variabel yang sengaja tidak dipakai.** `AWS_*`, `REDIS_*`, `MEMCACHED_HOST`, `BROADCAST_CONNECTION`
boleh dibiarkan; aplikasi tidak memakainya.

### 3.2 Konfigurasi aplikasi

| Berkas | Hal yang harus diperiksa di produksi |
| :--- | :--- |
| `config/certificate.php` | `disk=local`, format nomor, `max_attempts` |
| `config/database.php` | `busy_timeout` dan `journal_mode` masih `null`; lihat §3.3 |
| `config/filesystems.php` | Disk `local` berakar di `storage/app/private`, `serve=true` |
| `bootstrap/app.php` | `SecurityHeaders` global, `EnsureUserIsActive` pada grup web, alias `role` |
| `routes/console.php` | Jadwal `retention:archive-alumni` pukul 02.00 |

### 3.3 Pengaturan SQLite yang wajib

`config/database.php` saat ini menetapkan `busy_timeout`, `journal_mode`, dan `synchronous` ke
`null`. Untuk produksi, set:

```php
// config/database.php — koneksi sqlite
'busy_timeout' => 5000,
'journal_mode' => 'wal',
'synchronous' => 'normal',
```

Alternatif tanpa mengubah kode, jalankan sekali per database:

```bash
sqlite3 database/database.sqlite "PRAGMA journal_mode=WAL;"
sqlite3 database/database.sqlite "PRAGMA busy_timeout=5000;"
php artisan config:clear
```

`PRAGMA foreign_keys` diaktifkan Laravel secara default (`DB_FOREIGN_KEYS=true`); jangan
menonaktifkannya.

### 3.4 Reverse proxy dan HTTPS

Jika aplikasi berada di belakang reverse proxy, `$request->isSecure()` hanya benar bila proxy
dipercaya. Tanpa konfigurasi trusted proxy, HSTS tidak terkirim dan cookie aman dapat salah set.

Tambahkan pada `bootstrap/app.php` (usulan Sprint 2):

```php
->withMiddleware(function (Middleware $middleware): void {
    $middleware->trustProxies(at: [
        '127.0.0.1',
        // IP reverse proxy internal
    ]);
    // ...
})
```

Verifikasi setelah deploy:

```bash
curl -sSI https://arsip.domain.go.id/ | grep -iE 'strict-transport|x-content-type|x-frame|referrer'
```

---

## 4. Urutan Inisialisasi Satu Kali

Dijalankan berurutan pada host baru. Blok ini **idempoten** kecuali langkah yang membuat akun
(first admin) dan migrasi.

```bash
# 1. Ambil kode
cd /var/www
git clone <repo-url> arsip && cd arsip
git checkout main

# 2. Dependensi PHP tanpa paket pengembangan
composer install --no-dev --optimize-autoloader --no-interaction
composer audit --locked --no-dev

# 3. Environment
cp .env.example .env
php artisan key:generate --ansi
# edit .env: APP_ENV=production, APP_DEBUG=false, APP_URL=https,
#            SESSION_SECURE_COOKIE=true, LOG_LEVEL=warning

# 4. Database SQLite
mkdir -p database
touch database/database.sqlite
php artisan migrate --force

# 5. Aset frontend (butuh Node 20)
npm ci --include=dev
npm run build

# 6. Hak akses
chown -R www-data:www-data storage bootstrap/cache database
chmod -R ug+rwX storage bootstrap/cache database
chmod 640 .env

# 7. Akun admin pertama (peran admin sudah ada pada enum)
php artisan user:create-admin \
  --name="Nama Admin" \
  --email="admin@domain.go.id" \
  --password="kata-sandi-panjang-12+"

# 8. Optimasi konfigurasi
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

# 9. Health check
curl -fsS https://arsip.domain.go.id/up && echo "OK"
```

**Urutan seed (hanya bila memakai data demo di lingkungan non-produksi).**

1. `UserSeeder` → akun demo (`local`/`testing` saja).
2. `Program` → `Batch` → `TrainingSession`.
3. `Participant` → `Enrollment`.
4. `Assessment` → `Grade`.
5. `CertificateTemplate` → `CertificateNumberSequence` → `Certificate`.

Jangan menjalankan `DemoDataSeeder` di produksi; seeder itu menolak sendiri bila
`APP_ENV != local`, tetapi jangan mengandalkan penjagaan itu sebagai satu-satunya kontrol.

**Yang wajib diisi seeder/manual pada produksi.**

| Objek | Nilai wajib | Alasan |
| :--- | :--- | :--- |
| `users` pertama | peran `admin` | Tanpa admin, menu pengguna dan retensi tidak dapat diakses |
| `programs.kode_program` | huruf/angka/tanda hubung, maks 20 | Menjadi prefix nomor sertifikat |
| `programs.nilai_min_lulus` | 0–100 | Ambang kelulusan |
| `certificate_templates` | minimal satu `is_active=1`, `file_path` terisi | Penerbitan gagal tanpa template aktif |
| `certificate_templates.tanda_tangan_path` | berkas ada di disk | Tanpa gambar, PDF tetap terbit tanpa tanda tangan |
| `certificate_number_sequences.last_number` | nomor tertinggi yang sudah dipakai | Mencegah tabrakan nomor saat migrasi data |

**Catatan migrasi yang tidak boleh diulang.** `2026_10_27_000018_seed_default_alumni_retention_policy`
menyisipkan kebijakan retensi. Ini adalah data di dalam migrasi skema. Pada Sprint 2, pindahkan ke
seeder dan jadikan migrasi hanya membuat struktur (lihat `DATABASE_DESIGN_ERD.md` §6-12).

---

## 5. Health Check, Log, dan Operasi Harian

| Kebutuhan | Lokasi / Perintah | Ekspektasi |
| :--- | :--- | :--- |
| Health endpoint | `GET /up` | HTTP 200 |
| Log aplikasi | `storage/logs/laravel.log` | Rotasi harian; simpan 14 hari |
| Log web server | `/var/log/nginx/access.log`, `error.log` | Rotasi mingguan |
| Log PHP-FPM | `/var/log/php8.2-fpm.log` | Rotasi mingguan |
| Scheduler | `php artisan schedule:list` | `retention:archive-alumni` muncul, 02:00 |
| Antrean | `php artisan queue:monitor` | Tidak dipakai; kosong |
| Migrasi | `php artisan migrate:status` | Semua `Ran` |
| Audit terbaru | `php artisan tinker` → `AuditLog::latest('id')->limit(5)->get()` | Baris bertambah setelah aksi |
| Uji retensi manual | `php artisan retention:archive-alumni` | Mencetak jumlah per kebijakan |

**Rotasi log (usulan).** `/etc/logrotate.d/arsip`:

```text
/var/www/arsip/storage/logs/*.log {
    daily
    missingok
    rotate 14
    compress
    delaycompress
    notifempty
    create 0640 www-data www-data
}
```

**Cron scheduler.** Satu baris, wajib ada:

```cron
* * * * * cd /var/www/arsip && php artisan schedule:run >> /dev/null 2>&1
```

Tanpa cron, retensi tidak pernah berjalan dan `withoutOverlapping` tidak berarti apa-apa.

---

## 6. Backup dan Restore

### 6.1 Prinsip

- Backup **database** dan **berkas PDF/tanda tangan** harus diambil bersama; memulihkan database
  tanpa `storage/app/private` menghasilkan baris `certificates` yang menunjuk berkas hilang.
- Gunakan `sqlite3 .backup`, bukan `cp`, terutama saat WAL aktif.
- Simpan di **luar host aplikasi**. Backup di disk yang sama bukan backup.
- Backup yang belum diuji restore bukan backup.

### 6.2 Prosedur backup harian (usulan, wajib untuk ARSIP-021)

```bash
#!/usr/bin/env bash
set -euo pipefail

APP_DIR="/var/www/arsip"
DEST="/var/backups/arsip"
STAMP="$(date +%Y%m%d-%H%M)"
mkdir -p "$DEST/db" "$DEST/storage"

# Database: aman saat aplikasi berjalan
sqlite3 "$APP_DIR/database/database.sqlite" ".backup '$DEST/db/arsip-$STAMP.sqlite'"

# Berkas privat
tar -C "$APP_DIR/storage/app" -czf "$DEST/storage/private-$STAMP.tar.gz" private

# Kirim ke luar host (pilih salah satu)
# rclone copy "$DEST" remote:arsip-backup --include "*.sqlite" --include "*.tar.gz"
# rsync -az "$DEST/" backup@host-lain:/srv/backup/arsip/

# Retensi lokal: 7 harian + 4 mingguan + 12 bulanan dikelola rotasi terpisah
find "$DEST/db" -type f -name 'arsip-*.sqlite' -mtime +7 -delete
find "$DEST/storage" -type f -name 'private-*.tar.gz' -mtime +7 -delete
```

Jadwal usulan:

```cron
15 1 * * * /usr/local/bin/arsip-backup.sh >> /var/log/arsip-backup.log 2>&1
```

### 6.3 Target pemulihan

| Parameter | Nilai usulan | Status |
| :--- | :--- | :--- |
| **RPO** | ≤24 jam | Menunggu keputusan PRD §7.8-2 |
| **RTO** | ≤4 jam | Menunggu keputusan PRD §7.8-2 |
| Lokasi backup | Object storage / host terpisah | Belum ada |
| Enkripsi backup | Wajib (memuat data pribadi) | Belum ada |
| Uji restore | 1× sebelum go-live, lalu per kuartal | Belum pernah |

### 6.4 Prosedur restore

```bash
# 1. Hentikan penulisan
systemctl stop php8.2-fpm   # atau: docker compose stop app

# 2. Simpan kondisi sekarang sebelum menimpa
cp database/database.sqlite database/database.sqlite.before-restore

# 3. Pulihkan database
sqlite3 database/database.sqlite ".restore '/var/backups/arsip/db/arsip-YYYYMMDD-HHMM.sqlite'"

# 4. Pulihkan berkas privat
tar -C storage/app -xzf /var/backups/arsip/storage/private-YYYYMMDD-HHMM.tar.gz

# 5. Hak akses + integritas
chown -R www-data:www-data storage database
sqlite3 database/database.sqlite "PRAGMA integrity_check;"

# 6. Jalankan aplikasi dan verifikasi
systemctl start php8.2-fpm
php artisan migrate:status
php artisan storage:link   # hanya bila memakai disk public; e-ARSIP tidak memerlukannya
curl -fsS https://arsip.domain.go.id/up
```

**Verifikasi setelah restore (wajib dicatat).**

1. Login admin berhasil.
2. Dashboard menampilkan jumlah yang sama dengan sebelum insiden.
3. `/verify` dengan satu nomor yang diketahui menghasilkan `valid`.
4. Unduh satu PDF berhasil (membuktikan database dan storage konsisten).
5. `retention:archive-alumni` dijalankan manual dan mencetak jumlah yang wajar.
6. `sqlite3 ... "PRAGMA integrity_check;"` mengembalikan `ok`.

### 6.5 Uji restore (drill)

| Langkah | Bukti yang disimpan |
| :--- | :--- |
| Ambil backup terbaru | Nama berkas dan ukuran |
| Restore ke host terpisah | Tanggal, host, nama operator |
| Jalankan checklist §6.4 | Tangkapan layar atau log per langkah |
| Catat durasi | Menjadi dasar RTO nyata |
| Simpan hasil | `docs/prd/` atau tiket ARSIP-021 |

Status saat ini: **belum pernah dilakukan**.

---

## 7. Checklist Go-Live

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` terisi.
- [ ] HTTPS aktif dan `SESSION_SECURE_COOKIE=true`.
- [ ] Trusted proxy dikonfigurasi bila di belakang reverse proxy.
- [ ] `php artisan migrate --force` selesai tanpa error.
- [ ] `storage` dan `bootstrap/cache` dapat ditulis `www-data`.
- [ ] Aset Vite terbangun (`public/build/manifest.json` ada).
- [ ] `php artisan user:create-admin` membuat akun admin pertama.
- [ ] Template sertifikat aktif ada dan gambar tanda tangan dapat dibaca.
- [ ] Cron `schedule:run` berjalan; `schedule:list` menampilkan retensi.
- [ ] Backup harian terjadwal ke lokasi luar host.
- [ ] Uji restore berhasil dan didokumentasikan.
- [ ] `curl /verify?nomor=<nomor-uji>` menghasilkan `valid`.
- [ ] Header keamanan terlihat pada respons HTTPS.
- [ ] Smoke test RBAC: staf mendapat 403 di `/admin/users`, `/admin/retention`,
      `/admin/reissues/{id}/approve`.
- [ ] Audit terisi setelah login dan penerbitan sertifikat.
