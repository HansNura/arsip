# Use Case Specifications — e-ARSIP

| Metadata | Keterangan |
| :--- | :--- |
| **Versi Dokumen** | 1.0 |
| **Status** | Conditionally Approved (mengikuti `PRD_e-ARSIP.md` §7.8) |
| **Dokumen Induk** | [`PRD_e-ARSIP.md`](PRD_e-ARSIP.md) |
| **Diagram** | [`USE_CASE_DIAGRAM.md`](USE_CASE_DIAGRAM.md) |
| **Alur teknis** | [`ACTIVITY_DIAGRAMS.md`](ACTIVITY_DIAGRAMS.md) |
| **Tanggal Efektif** | 2026-12-14 |
| **Changelog v1.0** | Terbit awal: 19 spesifikasi, masing-masing dengan jalur penolakan dan kegagalan validasi |

**Konvensi penulisan.**

- Post-condition menuliskan **transisi status**, bukan hanya "tersimpan".
- Jalur alternatif wajib memuat minimal satu **penolakan** dan satu **kegagalan validasi**, kecuali
  use case baca-saja (yang tidak menulis status).
- Nama tabel dan nilai enum memakai istilah basis data apa adanya agar dapat dicari di kode.

---

## UC-AUTH-01 — Login / Logout

| Baris | Isi |
| :--- | :--- |
| **Aktor** | Staf Arsip, Admin. Tidak ada aktor pendukung. |
| **Pre-condition** | Pengguna belum memiliki sesi (untuk login). Untuk logout, sesi aktif dan pengguna terautentikasi. |
| **Post-condition** | Login berhasil: sesi baru membuat `sessions.id` baru, `users.last_login_at` diperbarui, baris `audit_logs` aksi `LOGIN`. Logout: sesi diinvalidate, `audit_logs` aksi `LOGOUT`, pengguna diarahkan ke `/`. |
| **Basic Path** | 1. Pengguna membuka `/login`.<br>2. Sistem menampilkan form email dan kata sandi.<br>3. Pengguna mengirim kredensial.<br>4. Sistem menormalisasi email ke lowercase dan memanggil `Auth::attempt` dengan syarat `is_active = true`.<br>5. Sistem meregenerasi ID sesi.<br>6. Sistem memperbarui `last_login_at` dan menulis `LOGIN`.<br>7. Sistem mengarahkan ke `/dashboard` atau ke halaman yang diminta sebelumnya. |
| **Alternative Path** | **A1 — Kredensial salah atau akun nonaktif.** `Auth::attempt` gagal → `ValidationException` pada `email`; pesan tidak membedakan "email tidak ada" dan "kata sandi salah"; tidak ada `LOGIN`.<br>**A2 — Rate limit.** Permintaan ke-6 dalam 1 menit per IP → HTTP 429; kredensial tidak dievaluasi.<br>**A3 — Sudah login.** Pengguna yang sudah login membuka `/login` → diarahkan ke `/dashboard`.<br>**A4 — Sesi pengguna dinonaktifkan di tengah jalan.** Request berikutnya ditolak `EnsureUserIsActive`: logout paksa, sesi diinvalidate, redirect ke `/login` dengan pesan.<br>**A5 — Validasi form.** Email kosong/bukan format email atau kata sandi kosong → pesan validasi; tidak ada percobaan autentikasi. |

---

## UC-AUTH-02 — Ubah Kata Sandi

| Baris | Isi |
| :--- | :--- |
| **Aktor** | Staf Arsip, Admin. |
| **Pre-condition** | Pengguna terautentikasi dan membuka `/profile`. |
| **Post-condition** | `users.password` berisi hash baru (cast `hashed`); `audit_logs` aksi `PASSWORD_CHANGE`; sesi saat ini tetap berlaku. |
| **Basic Path** | 1. Pengguna membuka `/profile`.<br>2. Sistem menampilkan form kata sandi saat ini, baru, dan konfirmasi.<br>3. Pengguna mengirim form.<br>4. `UpdatePasswordRequest` memverifikasi `current_password`.<br>5. Sistem menyimpan hash baru dan menulis `PASSWORD_CHANGE`.<br>6. Sistem menampilkan pesan berhasil. |
| **Alternative Path** | **A1 — Kata sandi saat ini salah.** Validator `current_password` gagal → pesan "Kata sandi saat ini tidak sesuai."; kata sandi tidak berubah.<br>**A2 — Konfirmasi tidak cocok.** Aturan `confirmed` gagal → pesan pada `password`.<br>**A3 — Terlalu pendek.** Panjang di bawah ambang (lihat PRD §7.8-5) → pesan pada `password`.<br>**A4 — Sesi berakhir.** Request ditolak `auth` → redirect `/login`. |

---

## UC-ADM-01 — Kelola Pengguna

| Baris | Isi |
| :--- | :--- |
| **Aktor** | Admin. |
| **Pre-condition** | Admin login; halaman `/admin/users`. |
| **Post-condition** | Baris `users` dibuat/diubah; `is_active` berubah; `audit_logs` memuat `CREATE_USER`, `UPDATE_USER`, `ACTIVATE_USER`, atau `DEACTIVATE_USER`. Pengguna yang dinonaktifkan kehilangan akses pada request berikutnya. |
| **Basic Path** | 1. Admin membuka daftar pengguna.<br>2. Admin memilih tambah atau edit.<br>3. Admin mengisi nama, email, peran, status aktif, dan kata sandi (opsional saat edit).<br>4. FormRequest menormalisasi email ke lowercase dan memvalidasi keunikan.<br>5. Sistem menyimpan perubahan dan menulis audit sebelum/sesudah.<br>6. `toggleActive` membalik `is_active` bila admin tidak mengubah akun sendiri. |
| **Alternative Path** | **A1 — Email sudah dipakai.** Aturan unique case-insensitive gagal → pesan "Email sudah digunakan."; tidak ada baris baru.<br>**A2 — Peran di luar enum.** Validasi `Rule::enum(UserRole::class)` gagal → pesan pada `role`.<br>**A3 — Admin menurunkan peran sendiri.** `role != admin` untuk akun sendiri → `ValidationException` "Anda tidak dapat mengubah peran akun sendiri."<br>**A4 — Admin menonaktifkan diri.** `is_active = false` untuk akun sendiri → ditolak; `toggleActive` pada diri sendiri juga ditolak.<br>**A5 — Kata sandi baru terlalu pendek atau konfirmasi salah.** Ditolak sebelum penyimpanan.<br>**A6 — Otorisasi gagal.** Staf Arsip mengakses `/admin/users` → 403 dari middleware `role:admin`. |

---

## UC-PRG-01 — Kelola Program

| Baris | Isi |
| :--- | :--- |
| **Aktor** | Staf Arsip, Admin. |
| **Pre-condition** | Pengguna login. |
| **Post-condition** | Baris `programs` dibuat/diubah; hapus mengisi `deleted_at` (soft delete). Program yang diarsipkan tidak muncul pada pilihan angkatan baru. |
| **Basic Path** | 1. Pengguna membuka `/admin/programs`.<br>2. Pengguna memilih tambah atau edit.<br>3. Pengguna mengisi kode, nama, deskripsi, standar kompetensi, durasi jam, nilai minimum lulus, status aktif.<br>4. Sistem memvalidasi `kode_program` unik dan `nilai_min_lulus` 0–100.<br>5. Sistem menyimpan dan kembali ke daftar dengan pesan berhasil. |
| **Alternative Path** | **A1 — Kode program duplikat.** Validasi `unique` gagal → pesan pada `kode_program`; data lama tidak berubah.<br>**A2 — Nilai minimum di luar 0–100.** Ditolak.<br>**A3 — Hapus program yang masih punya angkatan.** `batches()->exists()` benar → pesan "Program tidak dapat diarsipkan selama masih memiliki angkatan."; `deleted_at` tetap `NULL`.<br>**A4 — Durasi jam nol atau negatif.** Validasi `min:1` gagal.<br>**A5 — Program tidak ditemukan.** Route model binding → 404. |

---

## UC-BTC-01 — Kelola Angkatan & Pertemuan

| Baris | Isi |
| :--- | :--- |
| **Aktor** | Staf Arsip, Admin. |
| **Pre-condition** | Pengguna login; minimal satu program tersedia. |
| **Post-condition** | Baris `batches` dan/atau `training_sessions` dibuat/diubah; hapus angkatan mengisi `deleted_at` hanya bila tidak punya enrollment. |
| **Basic Path** | 1. Pengguna membuka `/admin/batches`.<br>2. Pengguna memilih tambah angkatan atau membuka detail angkatan.<br>3. Untuk angkatan: isi program, kode batch, nama, tahun, tanggal mulai/selesai, kuota, lokasi, status.<br>4. Untuk pertemuan: isi nomor pertemuan, tanggal, topik.<br>5. Sistem memvalidasi keunikan dan rentang tanggal.<br>6. Sistem menyimpan dan menampilkan detail angkatan. |
| **Alternative Path** | **A1 — Kode batch duplikat.** Ditolak dengan pesan.<br>**A2 — Tanggal selesai mendahului tanggal mulai.** `after_or_equal:tanggal_mulai` gagal → pesan pada `tanggal_selesai`.<br>**A3 — Tahun di luar 2000–2100.** Ditolak.<br>**A4 — Nomor pertemuan duplikat dalam angkatan.** Aturan unique `(batch_id, pertemuan_ke)` gagal → pesan; pertemuan lama tetap.<br>**A5 — Hapus angkatan yang punya enrollment.** Pemeriksaan memakai `withTrashed()` → pesan "Angkatan tidak dapat diarsipkan selama masih memiliki peserta terdaftar."; `deleted_at` tetap `NULL`.<br>**A6 — Program tidak valid.** `exists:programs,id` gagal. |

---

## UC-PES-01 — Pendaftaran Peserta

| Baris | Isi |
| :--- | :--- |
| **Aktor** | Staf Arsip, Admin. |
| **Pre-condition** | Pengguna login; angkatan ada dan dibuka pada `/admin/batches/{batch}`. |
| **Post-condition** | Baris `enrollments` baru dengan `status_pendaftaran` dari input dan `status_kelulusan = 'belum_dinilai'`; baris `participants` dibuat bila NIK belum ada, atau dipulihkan bila soft-deleted. Tidak ada mutasi nama/email peserta lama. |
| **Basic Path** | 1. Pengguna membuka detail angkatan.<br>2. Pengguna mengisi NIK, nama, email, telepon, tanggal daftar, status pendaftaran.<br>3. Sistem mencari peserta dengan `withTrashed()` berdasarkan NIK.<br>4. Sistem memeriksa duplikasi enrollment dan kuota.<br>5. Dalam satu transaksi: buat peserta bila tidak ada, pulihkan bila terhapus, lalu buat enrollment.<br>6. Sistem menampilkan pesan berhasil. |
| **Alternative Path** | **A1 — NIK bukan 16 digit.** Validasi `digits:16` gagal → pesan pada `nik`; tidak ada baris baru.<br>**A2 — Sudah terdaftar di angkatan itu.** Pesan "Peserta ini sudah terdaftar pada angkatan tersebut."; tidak ada enrollment kedua.<br>**A3 — Kuota penuh.** `kuota` tidak null dan jumlah enrollment ≥ kuota → pesan "Kuota angkatan sudah terpenuhi."<br>**A4 — Email tidak valid.** Validasi `email` gagal.<br>**A5 — Status pendaftaran di luar enum.** Ditolak.<br>**A6 — Kegagalan di tengah transaksi.** Seluruh transaksi di-rollback; tidak ada peserta "yatim".<br>**A7 — Nama/email berbeda untuk NIK yang sudah ada.** Sistem **tidak** memperbarui data peserta lama; perubahan hanya tersimpan bila peserta baru. Ini batasan yang dinyatakan (PRD Lampiran A KF-PES-01). |

---

## UC-PES-02 — Pencarian Peserta

| Baris | Isi |
| :--- | :--- |
| **Aktor** | Staf Arsip, Admin. |
| **Pre-condition** | Pengguna login. |
| **Post-condition** | Tidak ada mutasi data. Halaman menampilkan enrollment yang cocok, 20 per halaman, query string dipertahankan. |
| **Basic Path** | 1. Pengguna membuka `/admin/participants`.<br>2. Pengguna mengisi NIK, nama, tahun, dan/atau angkatan.<br>3. Sistem membangun query `LIKE '%q%'` pada NIK/nama serta filter relasi.<br>4. Sistem memaginasi hasil dan menampilkan empty state bila kosong. |
| **Alternative Path** | **A1 — Tahun di luar 2000–2100.** Validasi gagal → pesan; filter tidak diterapkan.<br>**A2 — Angkatan tidak ada.** `exists:batches,id` gagal.<br>**A3 — Hasil kosong.** Empty state "Tidak ada peserta yang cocok" dengan aksi reset filter.<br>**A4 — Kata kunci memuat `%` atau `_`.** Diperlakukan sebagai wildcard (belum di-escape); hasil dapat lebih luas dari yang dimaksud (PRD §7.8-12). |

---

## UC-ABS-01 — Catat Absensi

| Baris | Isi |
| :--- | :--- |
| **Aktor** | Staf Arsip, Admin. |
| **Pre-condition** | Pengguna login; angkatan memiliki minimal satu pertemuan dan satu enrollment. |
| **Post-condition** | Baris `attendance` dibuat/diperbarui dengan `dicatat_oleh`; status kosong menghapus baris. Tidak ada perubahan pada enrollment. |
| **Basic Path** | 1. Pengguna membuka detail angkatan.<br>2. Pengguna memilih pertemuan.<br>3. Pengguna menetapkan status per peserta (`hadir`, `izin`, `sakit`, `alpa`) atau mengosongkannya.<br>4. Sistem memverifikasi seluruh ID enrollment milik angkatan.<br>5. Dalam satu transaksi: `updateOrCreate` untuk status terisi, `delete` untuk status kosong.<br>6. Sistem menampilkan pesan berhasil. |
| **Alternative Path** | **A1 — ID enrollment bukan milik angkatan.** Jumlah ID yang cocok ≠ jumlah input → HTTP 422; tidak ada perubahan.<br>**A2 — Status di luar enum.** Validasi `Rule::enum(AttendanceStatus::class)` gagal.<br>**A3 — Pertemuan bukan milik angkatan.** `abort_unless(batch_id sama)` → 404.<br>**A4 — Payload absensi kosong.** `sometimes|array` lolos; tidak ada baris diubah. |

---

## UC-NIL-01 — Input Nilai & Kelulusan

| Baris | Isi |
| :--- | :--- |
| **Aktor** | Staf Arsip, Admin. |
| **Pre-condition** | Pengguna login; enrollment milik angkatan yang dibuka; program memiliki `nilai_min_lulus`. |
| **Post-condition** | `enrollments.nilai_akhir` diperbarui dan `status_kelulusan` menjadi `belum_dinilai`, `lulus`, atau `tidak_lulus`. Perubahan nilai **belum** diaudit pada implementasi saat ini (PRD Lampiran A). |
| **Basic Path** | 1. Pengguna membuka detail angkatan.<br>2. Pengguna mengisi nilai akhir pada baris peserta.<br>3. Sistem memvalidasi 0–100.<br>4. Sistem membandingkan nilai dengan `programs.nilai_min_lulus`.<br>5. Sistem menyimpan nilai dan status kelulusan.<br>6. Sistem menampilkan pesan berhasil. |
| **Alternative Path** | **A1 — Nilai di luar 0–100.** Validasi `min:0|max:100` gagal.<br>**A2 — Nilai dikosongkan.** `status_kelulusan` menjadi `belum_dinilai`, `nilai_akhir` menjadi `NULL`; sertifikat yang sudah ada tidak dibatalkan otomatis.<br>**A3 — Nilai di bawah ambang.** Status menjadi `tidak_lulus`; penerbitan sertifikat berikutnya ditolak.<br>**A4 — Enrollment bukan milik angkatan.** 404. |

---

## UC-SERT-01 — Terbitkan Sertifikat

| Baris | Isi |
| :--- | :--- |
| **Aktor** | Staf Arsip, Admin. Aktor pendukung: layanan PDF, QR, dan penyimpanan berkas. |
| **Pre-condition** | Pengguna login; enrollment berstatus `lulus`; minimal satu `certificate_templates` dengan `is_active = true`; disk sertifikat dapat ditulis. |
| **Post-condition** | Baris `certificates` baru `status = 'aktif'` dengan `nomor_sertifikat`, `qr_token`, `file_path`, `file_hash`; PDF tersimpan di disk privat; `certificate_number_sequences.last_number` bertambah; `audit_logs` aksi `ISSUE_CERTIFICATE`. |
| **Basic Path** | 1. Pengguna memilih enrollment yang lulus.<br>2. Pengguna menekan terbitkan.<br>3. Sistem memeriksa kelulusan dan tidak adanya sertifikat aktif.<br>4. Sistem memilih template aktif versi tertinggi.<br>5. Sistem mengalokasikan nomor dalam transaksi `INSERT OR IGNORE` + `UPDATE ... RETURNING`.<br>6. Sistem membuat `qr_token` 48 karakter dan URL verifikasi.<br>7. Sistem merender PDF A4 landscape, menyimpannya, dan menghitung `file_hash`.<br>8. Sistem membuat baris `certificates` dalam transaksi dan menulis audit.<br>9. Sistem menampilkan nomor sertifikat. |
| **Alternative Path** | **A1 — Peserta tidak lulus.** `ValidationException` "Sertifikat hanya dapat diterbitkan untuk peserta yang lulus."; nomor tidak dialokasikan.<br>**A2 — Sudah punya sertifikat aktif.** Ditolak sebelum alokasi nomor.<br>**A3 — Tidak ada template aktif.** `ValidationException` "Belum ada template sertifikat aktif."<br>**A4 — Pelanggaran unik nomor.** Alokasi diulang maksimal `certificate.max_attempts`; bila tetap gagal, exception diteruskan dan PDF yang sudah dibuat dihapus.<br>**A5 — Konten PDF gagal dirender.** Exception sebelum transaksi database; tidak ada baris `certificates`.<br>**A6 — Gagal menulis disk.** Exception; tidak ada baris `certificates`.<br>**A7 — Gagal insert database setelah PDF tersimpan.** Rollback transaksi dan penghapusan PDF kompensasi.<br>**A8 — Balapan dua permintaan.** Partial unique index menolak insert kedua; satu permintaan gagal dengan error, bukan dua sertifikat aktif. |

---

## UC-SERT-02 — Terbitkan Massal

| Baris | Isi |
| :--- | :--- |
| **Aktor** | Staf Arsip, Admin. Aktor pendukung: UC-SERT-01. |
| **Pre-condition** | Pengguna login; angkatan dipilih; ada enrollment lulus tanpa sertifikat aktif. |
| **Post-condition** | Sertifikat diterbitkan untuk sebagian atau seluruh kandidat; ringkasan `issued`/`skipped`/`failed` ditampilkan; setiap sertifikat yang berhasil tetap ada meskipun kandidat lain gagal. |
| **Basic Path** | 1. Pengguna memilih angkatan pada `/admin/certificates`.<br>2. Pengguna menekan "Terbitkan semua".<br>3. Sistem menghitung `skipped` = enrollment lulus yang sudah punya sertifikat aktif.<br>4. Sistem mengambil kandidat sisanya secara bertahap (50 per chunk).<br>5. Untuk setiap kandidat, sistem menjalankan UC-SERT-01.<br>6. Sistem menghitung `issued` dan `failed`.<br>7. Sistem menampilkan ringkasan dan pesan error per enrollment bila ada. |
| **Alternative Path** | **A1 — Kegagalan satu kandidat.** Exception ditangkap, dihitung `failed`, pesan disimpan per ID; kandidat berikutnya diproses.<br>**A2 — Semua kandidat sudah punya sertifikat aktif.** `issued = 0`, `skipped = n`, tidak ada PDF baru.<br>**A3 — Tidak ada kandidat lulus.** Ringkasan 0/0/0; halaman tetap terbuka.<br>**A4 — Pelanggaran unik yang tidak tertangani controller.** `QueryException` dari balapan dapat menghasilkan HTTP 500 (celah Sprint 1).<br>**A5 — Angkatan tidak ada.** `exists:batches,id` gagal atau route binding 404. |

---

## UC-SERT-03 — Kelola Template Sertifikat

| Baris | Isi |
| :--- | :--- |
| **Aktor** | Admin (target spec). Implementasi saat ini juga mengizinkan Staf Arsip — lihat PRD §7.8-6. |
| **Pre-condition** | Pengguna login; ada `certificate_templates` aktif. |
| **Post-condition** | `certificate_templates.nama_penandatangan`, `jabatan_penandatangan`, dan/atau `tanda_tangan_path` diperbarui; berkas lama dihapus dari disk bila diganti/dihapus; `audit_logs` aksi `UPDATE_CERTIFICATE_TEMPLATE` dengan data sebelum/sesudah. |
| **Basic Path** | 1. Admin membuka `/admin/certificate-template`.<br>2. Sistem menampilkan template aktif dan pratinjau tanda tangan.<br>3. Admin mengisi nama/jabatan dan/atau mengunggah gambar.<br>4. Sistem memvalidasi tipe dan ukuran berkas.<br>5. Sistem menyimpan berkas baru, menghapus berkas lama, dan memperbarui baris.<br>6. Sistem menulis audit dan menampilkan pesan berhasil. |
| **Alternative Path** | **A1 — Berkas bukan gambar atau >1 MB.** Validasi `image|mimes:png,jpg,jpeg|max:1024` gagal; `tanda_tangan_path` tidak berubah dan berkas lama tetap ada.<br>**A2 — Tidak ada template aktif.** `abort_if(...)` → 404.<br>**A3 — Admin memilih hapus tanda tangan.** `hapus_tanda_tangan = true` dan ada berkas → berkas dihapus, kolom menjadi `NULL`.<br>**A4 — Unggah baru tanpa mencentang hapus.** Berkas lama dihapus setelah berkas baru tersimpan, lalu kolom menunjuk berkas baru.<br>**A5 — Staf mengakses langsung.** Pada implementasi saat ini **berhasil** (defect); pada target spec harus 403. |

---

## UC-SERT-04 — Unduh Sertifikat

| Baris | Isi |
| :--- | :--- |
| **Aktor** | Staf Arsip, Admin. |
| **Pre-condition** | Pengguna login dengan peran yang diizinkan; baris `certificates` ada; `file_path` terisi. |
| **Post-condition** | Tidak ada mutasi database. Berkas PDF dikirim sebagai unduhan. |
| **Basic Path** | 1. Pengguna menekan unduh pada daftar sertifikat.<br>2. Sistem memeriksa keberadaan berkas di disk privat.<br>3. Sistem menyanitasi nomor menjadi nama berkas.<br>4. Sistem mengirim PDF dengan `Content-Type: application/pdf`. |
| **Alternative Path** | **A1 — Berkas tidak ada di disk.** 404 "Berkas sertifikat tidak ditemukan."; baris database tidak diubah.<br>**A2 — `file_path` kosong/null.** 404.<br>**A3 — Tanpa sesi.** Redirect ke `/login` karena middleware `auth`.<br>**A4 — Peran tidak diizinkan.** 403 dari middleware `role`.<br>**A5 — Isi berkas tidak cocok dengan `file_hash`.** Tidak terdeteksi; integritas tidak diverifikasi saat unduh (celah yang dinyatakan). |

---

## UC-VRF-01 — Verifikasi Sertifikat

| Baris | Isi |
| :--- | :--- |
| **Aktor** | Publik. Aktor pendukung: Staf Arsip dan Admin (sebagai pengguna terautentikasi yang membuka halaman yang sama). |
| **Pre-condition** | Data sertifikat ada pada `v_public_certificate` (atau tidak ada, untuk hasil `tidak_ditemukan`). |
| **Post-condition** | Halaman atau JSON menampilkan `hasil` dan kolom aman; satu baris `verification_logs` tertulis untuk **setiap** percobaan; tidak ada mutasi pada `certificates`. |
| **Basic Path** | 1. Publik membuka `/verify` atau memindai QR menuju `/verify/s/{token}` atau memanggil `/api/verify?nomor=`.<br>2. Sistem memvalidasi input (nomor wajib, maks 120; token 16–64 alfanumerik).<br>3. Sistem membaca view publik (nomor) atau join `certificates.qr_token` (token).<br>4. Sistem menetapkan hasil: tidak ada → `tidak_ditemukan`; `status = aktif` → `valid`; selain itu → `dibatalkan`.<br>5. Sistem menulis `verification_logs` (input, certificate_id, hasil, IP, UA).<br>6. Sistem menampilkan hasil; API mengembalikan `{hasil, sertifikat}`. |
| **Alternative Path** | **A1 — Nomor kosong.** Validasi gagal (POST) atau halaman form ditampilkan (GET tanpa query).<br>**A2 — Token tidak sesuai pola.** Route tidak cocok → 404.<br>**A3 — Rate limit terlampaui.** HTTP 429; **tidak ada** baris log untuk permintaan yang ditolak (throttle berjalan sebelum controller).<br>**A4 — Sertifikat berstatus `diganti` atau `dibatalkan`.** Hasil `dibatalkan`; data aman tetap ditampilkan agar publik tahu nomor itu pernah ada.<br>**A5 — Nomor tidak ditemukan.** `hasil = tidak_ditemukan`, `sertifikat = null`, log tetap ditulis dengan `certificate_id = NULL`.<br>**A6 — Peserta sudah dihapus.** View memfilter `p.deleted_at IS NULL`, sehingga hasilnya `tidak_ditemukan`. |

---

## UC-RIL-01 — Penerbitan Ulang

| Baris | Isi |
| :--- | :--- |
| **Aktor** | Staf Arsip. Aktor pendukung: Admin (memberi keputusan), UC-SERT-01. |
| **Pre-condition** | Pengguna login; sertifikat asal berstatus `aktif`; tidak ada permohonan `diajukan`/`disetujui` lain untuk sertifikat itu. |
| **Post-condition** | Baris `certificate_reissues` baru `status = 'diajukan'` dengan `diproses_oleh`; audit `CREATE_REISSUE`. Setelah keputusan: `disetujui` atau `ditolak`. Setelah pemrosesan: `selesai`, sertifikat lama `diganti`, sertifikat baru `aktif`, `replaced_by_id` dan `new_certificate_id` terisi. |
| **Basic Path** | 1. Staf membuka `/admin/reissues/create`.<br>2. Staf mengisi nomor sertifikat, alasan, nama/kontak pemohon.<br>3. Sistem mencari sertifikat dan memeriksa status serta permohonan terbuka.<br>4. Sistem membuat permohonan `diajukan` dan menulis audit.<br>5. Admin membuka detail dan menekan setujui/tolak dengan catatan.<br>6. Sistem memeriksa status `diajukan` dan memastikan penyetuju ≠ pengaju.<br>7. Staf memproses permohonan `disetujui`: dalam satu transaksi, sertifikat lama → `diganti`, terbitkan sertifikat baru, isi relasi, status reissue → `selesai`, tulis audit.<br>8. Sistem menampilkan nomor sertifikat pengganti. |
| **Alternative Path** | **A1 — Nomor sertifikat tidak ditemukan.** Pesan "Nomor sertifikat tidak ditemukan."; tidak ada baris baru.<br>**A2 — Sertifikat tidak aktif.** Pesan "Hanya sertifikat aktif yang dapat diajukan penerbitan ulang."<br>**A3 — Sudah ada permohonan terbuka.** Pesan "Sudah ada permohonan reissue yang belum selesai untuk sertifikat ini."<br>**A4 — Alasan kosong.** Validasi `required|max:2000` gagal.<br>**A5 — Penyetuju sama dengan pengaju.** Pesan "Penyetuju harus berbeda dari staf yang mengajukan permohonan."; status tetap `diajukan`.<br>**A6 — Permohonan sudah diputuskan.** `ensurePending` menolak dengan "Permohonan ini sudah diputuskan sebelumnya."<br>**A7 — Tolak tanpa catatan.** Validasi `required` pada `catatan_keputusan` gagal.<br>**A8 — Proses sebelum disetujui.** Pesan "Hanya permohonan yang sudah disetujui yang dapat diproses."<br>**A9 — Sertifikat asal tidak lagi aktif saat diproses.** Pesan "Sertifikat asal sudah tidak aktif dan tidak dapat diganti."<br>**A10 — Penerbitan pengganti gagal.** Transaksi rollback; PDF baru yang sempat tersimpan dihapus; status lama tidak berubah.<br>**A11 — Staf mencoba approve/reject.** 403 dari middleware `role:admin`. |

---

## UC-RIL-02 — Setujui / Tolak Reissue

| Baris | Isi |
| :--- | :--- |
| **Aktor** | Admin. |
| **Pre-condition** | Permohonan berstatus `diajukan`; admin login; admin bukan pengaju. |
| **Post-condition** | `status` → `disetujui` atau `ditolak`; `disetujui_oleh` dan `decided_at` terisi; `catatan_keputusan` tersimpan; audit `APPROVE_REISSUE`/`REJECT_REISSUE` dengan data sebelum/sesudah. |
| **Basic Path** | 1. Admin membuka detail permohonan.<br>2. Admin membaca alasan, sertifikat asal, dan pengaju.<br>3. Admin mengisi catatan lalu menekan setujui atau tolak.<br>4. Sistem memeriksa status dan identitas penyetuju.<br>5. Sistem menyimpan keputusan dan menulis audit.<br>6. Sistem menampilkan pesan hasil. |
| **Alternative Path** | **A1 — Menolak tanpa catatan.** Validasi gagal "Alasan penolakan wajib diisi."<br>**A2 — Penyetuju adalah pengaju.** Ditolak; status tidak berubah.<br>**A3 — Status bukan `diajukan`.** Ditolak "Permohonan ini sudah diputuskan sebelumnya."<br>**A4 — Bukan admin.** 403.<br>**A5 — Catatan melebihi 2.000 karakter.** Validasi gagal. |

---

## UC-RPT-01 — Rekap & Ekspor Kelulusan

| Baris | Isi |
| :--- | :--- |
| **Aktor** | Staf Arsip, Admin. |
| **Pre-condition** | Pengguna login; ada angkatan berstatus `selesai` dengan `tanggal_selesai` terisi. |
| **Post-condition** | Halaman menampilkan agregat; ekspor menghasilkan XLSX atau PDF dan menulis `audit_logs` aksi `EXPORT` beserta filter dan jumlah baris. Tidak ada mutasi data domain. |
| **Basic Path** | 1. Pengguna membuka `/admin/reports/graduation`.<br>2. Pengguna mengisi rentang tanggal (opsional, berpasangan).<br>3. Sistem memilih enrollment pada angkatan selesai, batch dan peserta tidak terhapus.<br>4. Sistem mengelompokkan per program+tahun dan menghitung total, lulus, tidak lulus, belum dinilai.<br>5. Pengguna memilih ekspor XLSX atau PDF.<br>6. Sistem menulis audit `EXPORT` lalu mengirim berkas. |
| **Alternative Path** | **A1 — Hanya satu tanggal diisi.** `required_with` gagal → pesan pada pasangan tanggal; tidak ada ekspor.<br>**A2 — `to` sebelum `from`.** Aturan `after_or_equal` gagal.<br>**A3 — Format ekspor selain xlsx/pdf.** 404.<br>**A4 — Tidak ada data.** Tabel kosong dengan empty state; ekspor tetap menghasilkan berkas dengan header saja.<br>**A5 — Angkatan belum selesai.** Tidak dihitung sama sekali, meskipun sudah punya nilai. |

---

## UC-RET-01 — Retensi & Pemulihan

| Baris | Isi |
| :--- | :--- |
| **Aktor** | Admin. Aktor pendukung: scheduler harian. |
| **Pre-condition** | Admin login (untuk mengelola kebijakan) atau scheduler berjalan (untuk eksekusi); tabel `retention_policies` tersedia. |
| **Post-condition** | Kebijakan dibuat/diubah dan satu kebijakan aktif per `entity_type`; eksekusi mengisi `archived_at`, `storage_tier`, atau `deleted_at`; pemulihan mengosongkan `archived_at` dan mengembalikan `storage_tier = 'hot'`; `audit_logs` mencatat `CREATE_RETENTION_POLICY`, `UPDATE_RETENTION_POLICY`, `RETENTION_ARCHIVE`, atau `RESTORE_PARTICIPANT`. |
| **Basic Path** | 1. Admin membuka `/admin/retention`.<br>2. Admin membuat atau mengubah kebijakan (nama, masa 1–100 tahun, aksi, aktif).<br>3. Sistem menyimpan dan, bila aktif, menonaktifkan kebijakan `participants` lain.<br>4. Scheduler 02:00 menjalankan `retention:archive-alumni` tanpa tumpang tindih.<br>5. Untuk setiap kebijakan aktif, sistem menghitung cutoff `now - retention_years`.<br>6. Sistem memilih peserta yang seluruh enrollment-nya selesai+lulus dengan `batches.tanggal_selesai < cutoff`.<br>7. Sistem menerapkan aksi per peserta dalam transaksi, per 200 baris.<br>8. Sistem menulis `RETENTION_ARCHIVE` dengan jumlah diproses. |
| **Alternative Path** | **A1 — Nama kebijakan duplikat.** Validasi unique gagal.<br>**A2 — Masa retensi 0 atau >100.** Ditolak.<br>**A3 — Aksi di luar `arsipkan|cold_storage|hapus_lembut`.** Ditolak.<br>**A4 — Peserta masih punya enrollment belum selesai.** `whereDoesntHave` gagal → peserta tidak diarsipkan.<br>**A5 — Angkatan tanpa `tanggal_selesai`.** Tidak memenuhi `whereDate(..., '<', cutoff)` → tidak diarsipkan.<br>**A6 — Pemulihan peserta yang tidak ada.** 404.<br>**A7 — Pemulihan peserta yang tidak terhapus.** `restore()` tidak berefek negatif; `archived_at` tetap dikosongkan.<br>**A8 — Eksekusi bersamaan.** `withoutOverlapping()` mencegah dua proses retensi berjalan bersamaan. |

---

## UC-DASH-01 — Lihat Dashboard

| Baris | Isi |
| :--- | :--- |
| **Aktor** | Staf Arsip, Admin. |
| **Pre-condition** | Pengguna login. |
| **Post-condition** | Tidak ada mutasi data. Empat angka ditampilkan: peserta, angkatan, sertifikat aktif, reissue `diajukan`. |
| **Basic Path** | 1. Pengguna membuka `/dashboard`.<br>2. Sistem menghitung empat agregat.<br>3. Sistem menampilkan kartu statistik dan tautan cepat. |
| **Alternative Path** | **A1 — Belum ada data.** Semua angka `0`; halaman tetap tampil, bukan error.<br>**A2 — Sesi berakhir.** Redirect `/login`.<br>**A3 — Peserta terarsip.** `Participant::count()` menghitung peserta non-soft-deleted, termasuk yang `archived_at` terisi; angka dapat lebih besar dari alumni aktif. Perilaku ini dinyatakan, bukan dianggap bug. |

---

## Matriks Cakupan UC → KF → US

| UC | KF | US |
| :--- | :--- | :--- |
| UC-AUTH-01 | KF-AUTH-01, KF-AUTH-03 | US-AUTH-01 |
| UC-AUTH-02 | KF-AUTH-02 | US-AUTH-02 |
| UC-ADM-01 | KF-ADM-01, KF-ADM-02 | US-ADM-01 |
| UC-PRG-01 | KF-PRG-01 | US-PRG-01 |
| UC-BTC-01 | KF-BTC-01, KF-BTC-02 | US-BTC-01 |
| UC-PES-01 | KF-PES-01 | US-PES-01 |
| UC-PES-02 | KF-PES-02 | US-PES-02 |
| UC-ABS-01 | KF-ABS-01 | US-ABS-01 |
| UC-NIL-01 | KF-NIL-01 | US-NIL-01 |
| UC-SERT-01 | KF-SERT-01, KF-SERT-03, KF-SERT-04, KF-SERT-05 | US-SERT-01 |
| UC-SERT-02 | KF-SERT-02 | US-SERT-02 |
| UC-SERT-03 | KF-SERT-07 | US-SERT-04 |
| UC-SERT-04 | KF-SERT-06 | US-SERT-03 |
| UC-VRF-01 | KF-VRF-01, KF-VRF-02, KF-VRF-03, KF-VRF-04, KF-AUD-02 | US-VRF-01, US-AUD-01 |
| UC-RIL-01 | KF-RIL-01, KF-RIL-03, KF-AUD-01 | US-RIL-01 |
| UC-RIL-02 | KF-RIL-02, KF-AUD-01 | US-RIL-01 |
| UC-RPT-01 | KF-RPT-01, KF-RPT-02 | US-RPT-01 |
| UC-RET-01 | KF-RET-01, KF-RET-02, KF-RET-03 | US-RET-01 |
| UC-DASH-01 | KF-DASH-01 | US-DASH-01 |
