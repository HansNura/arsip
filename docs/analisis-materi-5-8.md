# Analisis Materi Kearsipan (Part 5–8) → e-ARSIP

| Metadata | Keterangan |
| :--- | :--- |
| **Sumber** | `materi/Part 5.pdf` s.d. `Part 8.pdf` (Ricak Agus Setiawan, M.S.I) |
| **Konteks** | `materi/Part 1–4.pdf` dipakai sebagai latar alur kearsipan |
| **Objek** | Aplikasi e-ARSIP — sistem arsip sertifikat pelatihan |
| **Tujuan** | Memetakan isi materi ke fitur nyata, menandai yang sudah/sebagian/belum, dan menyusun backlog implementasi |
| **Tanggal** | 2026-12-14 |
| **Status** | Referensi teori — **bukan** daftar pekerjaan tugas |
| **Cara pakai** | Bagian 3 untuk melihat cepat. Bagian 8 untuk daftar fitur. Bagian 9–10 untuk desain dan prioritas. Bagian 11 untuk menyusun laporan. |

**Kesimpulan satu paragraf.** e-ARSIP saat ini adalah **EDMS khusus satu jenis arsip** (sertifikat
pelatihan) yang sudah memenuhi sebagian karakteristik Part 5 (hash SHA-256, audit append-only,
RBAC dasar, metadata, retensi) dan sebagian skenario negatif Part 6 (tamper terdeteksi, akses
ditolak). Yang belum ada adalah inti tata kelola arsip pada Part 6–8: **klasifikasi + JRA**,
**deklarasi arsip terkunci**, **versi dokumen**, **hierarki penyimpanan fisik**, **layanan pinjam**,
**berita acara penyusutan**, **arsip vital**, **dashboard AP/AK**, dan **backup 3-2-1**. Materi
Part 5–8 tidak menuntut e-ARSIP menjadi sistem arsip umum; yang dituntut adalah **membuktikan
prinsip kearsipan di dalam domain sertifikat**, lalu memperluasnya ke dokumen pendukung
(berita acara, daftar hadir, undangan).

> **Rencana eksekusi** dari analisis ini ada di
> [`rencana-implementasi-materi.md`](rencana-implementasi-materi.md): 9 tahap, 59 tugas, dan
> pembagian beban Hans/Salman.

> **Penting — batas tugas (audit 2026-12-14).** Dokumen tugas hanya memuat **FR-01 sampai FR-06**
> dan tidak meminta klasifikasi, JRA, peminjaman, berita acara, level akses, OCR, maupun backup.
> Seluruh rekomendasi `F5-*`, `F6-*`, `F7-*`, `F8-*` di dokumen ini adalah **bahan teori untuk
> BAB II**, bukan pekerjaan yang dinilai. Rencana yang sesuai tugas ada di
> [`rencana-implementasi-tugas.md`](rencana-implementasi-tugas.md); hasil auditnya di
> [`audit-kesesuaian-tugas.md`](audit-kesesuaian-tugas.md).

---

## 1. Ringkasan Delapan Part

| Part | Judul | Inti yang harus dipahami | Hubungan langsung ke e-ARSIP |
| :--- | :--- | :--- | :--- |
| 1 | Pengantar Kearsipan | Definisi, karakteristik, jenis, nilai, siklus hidup arsip | Menentukan e-ARSIP berada di fase **creation → use → maintenance → disposition** |
| 2 | Surat Masuk & Keluar | Konsep surat, prosedur, penyimpanan | Belum ada modul korespondensi; relevan bila arsip diperluas ke surat |
| 3 | Penyimpanan Arsip | Sistem alphabet, subjek, numerik, geografis, kronologis | e-ARSIP memakai **sistem numerik** (nomor sertifikat) + subjek (program) |
| 4 | Pelayanan, Peminjaman, Pengawasan | Pelayanan informasi/salinan/pinjam fisik, pengawasan | Belum ada bon pinjam digital dan pengawasan akses |
| **5** | **Manajemen Dokumen Elektronik (EDMS)** | Dokumen vs arsip, komponen arsip, born-digital vs digitized, media, **7 karakteristik EDMS** | Menjadi **kerangka penilaian** kesiapan e-ARSIP sebagai EDMS |
| **6** | **Perancangan & Implementasi Prototipe SIMAE/EDMS** | Requirement, 5 modul, 7 tabel, state machine, workflow, UI, negative testing | Menjadi **daftar fitur dan skema** yang diminta dosen |
| **7** | **Penyusutan Arsip** | JRA, penilaian, pemindahan, pemusnahan, penyerahan arsip statis | e-ARSIP baru punya **retensi sederhana**, belum penyusutan ber-BA |
| **8** | **Pemeliharaan, Arsip Vital, Keamanan Informasi** | Preservation, 3 lapis perlindungan, emergency plan, CIA, backup 3-2-1, UU PDP | e-ARSIP baru kuat di **integrity**; confidentiality/availability belum lengkap |

---

## 2. Posisi e-ARSIP dalam Kerangka Materi

| Konsep materi | Posisi e-ARSIP |
| :--- | :--- |
| **Jenis sistem** | EDMS/SIMAE khusus arsip sertifikat pelatihan, bukan arsip umum |
| **Jenis penciptaan** | **Born-digital** — sertifikat dibuat sistem, bukan hasil pindai |
| **Komponen arsip (Part 5)** | Konten = PDF sertifikat; Struktur = tata letak A4 landscape; Konteks = nomor, tanggal, penerbit, program, angkatan, hash, audit |
| **Siklus hidup** | Creation (terbit) → Use (verifikasi/unduh) → Maintenance (retensi) → Disposition (arsip/cold/hapus lembut) |
| **Sistem penyimpanan (Part 3)** | Numerik (nomor urut per program/tahun) + subjek (program pelatihan) |
| **Klasifikasi arsip (Part 6–7)** | Belum ada pohon klasifikasi; kode program dipakai sebagai prefix nomor, bukan kode klasifikasi |
| **Status record (Part 6)** | Sertifikat berstatus `aktif`/`dibatalkan`/`diganti` — bukan `DRAFT/ACTIVE_RECORD/INACTIVE_RECORD` |
| **Arsip vital (Part 8)** | Sertifikat dan daftar nilai berpotensi vital; belum ada penandaan khusus |
| **Tingkat akses (Part 6/8)** | Hanya 2 peran; belum ada SKKAAD (Biasa s.d. Sangat Rahasia) |

**Empat karakteristik arsip yang wajib dibuktikan.**

| Karakteristik | Bukti yang sudah ada | Yang masih kurang |
| :--- | :--- | :--- |
| **Autentik** | PDF dibuat sistem, nomor unik, QR token, `diterbitkan_oleh`, audit penerbitan | Tanda tangan masih gambar, bukan TTE; tidak ada pernyataan "official record" eksplisit |
| **Utuh (integrity)** | `file_hash` SHA-256, diverifikasi saat unduh (sejak v1.1), audit append-only | Belum ada pemeriksaan hash berkala; belum ada versi dokumen |
| **Legal** | Status sertifikat, alasan pembatalan (kolom ada), audit keputusan reissue | Belum ada berita acara, belum ada dasar JRA, pembatalan belum punya UI |
| **Terpercaya** | Verifikasi publik 3 jalur, log verifikasi | Belum ada klasifikasi akses, watermark, atau pembatasan unduh/cetak |

---

## 3. Peta Cepat: Materi vs Kondisi Aplikasi

Keterangan status: **Sudah** = tersedia dan teruji; **Sebagian** = ada fondasi tetapi belum lengkap;
**Belum** = tidak ada.

| # | Tuntutan materi | Part | Status | Bukti / kekurangan |
| :---: | :--- | :---: | :--- | :--- |
| 1 | Arsip terkunci setelah dideklarasikan | 5, 6 | **Sebagian** | Tidak ada route edit sertifikat, tetapi tidak ada `is_locked`/deklarasi eksplisit |
| 2 | Version control dokumen | 5, 6 | **Sebagian** | `certificate_templates.versi`; reissue membentuk rantai `replaced_by_id`; tidak ada tabel versi umum |
| 3 | Workflow & monitoring status | 5, 6 | **Sebagian** | Reissue punya alur ajukan → setujui/tolak → proses; tidak ada riwayat tahapan generik |
| 4 | Metadata indexing & pencarian | 5, 6 | **Sebagian** | Filter nomor/nama/status/angkatan; **belum full-text** isi PDF |
| 5 | RBAC & keamanan berlapis | 5, 6, 8 | **Sebagian** | 2 peran + middleware; belum ada level akses, view/download/print granular, 2FA |
| 6 | Immutable audit trail | 5, 6, 8 | **Sudah** | `audit_logs` + trigger append-only + 9 aksi operasional (v1.1) |
| 7 | Records declaration & retensi | 5, 6, 7 | **Sebagian** | `retention_policies` + scheduler; belum ada JRA aktif/inaktif/nasib akhir |
| 8 | Backup, DR & redundancy | 5, 6, 8 | **Belum** | Belum ada backup otomatis, 3-2-1, restore drill |
| 9 | Master klasifikasi 3 level | 6, 7 | **Belum** | Tidak ada tabel klasifikasi |
| 10 | Hierarki penyimpanan virtual | 6 | **Belum** | Tidak ada kabinet/map/laci/lokasi fisik |
| 11 | Layanan pinjam & out-guide | 6 | **Belum** | Tidak ada `record_loans` |
| 12 | Monitoring jatuh tempo status 0–3 | 6 | **Sebagian** | Retensi jalan otomatis, tetapi tidak ada indikator/peringatan |
| 13 | Executive dashboard AP & AK | 6 | **Belum** | Dashboard hanya 4 angka dasar |
| 14 | Secure viewer + watermark + badge hash | 6, 8 | **Belum** | PDF diunduh langsung; tidak ada viewer berwatermark |
| 15 | Berita acara (alih media/pindah/musnah) | 6, 7 | **Belum** | Tidak ada tabel/route BA |
| 16 | Penilaian arsip (appraisal) | 7 | **Belum** | Tidak ada nilai guna primer/sekunder |
| 17 | Pemusnahan ber-BA | 7 | **Belum** | Retensi hanya soft delete tanpa BA |
| 18 | Penyerahan arsip statis | 7 | **Belum** | Tidak ada alur ANRI/LKD/LKPT |
| 19 | Klasifikasi akses SKKAAD | 6, 8 | **Belum** | Hanya `admin`/`staf_arsip` |
| 20 | Backup 3-2-1 + off-site | 8 | **Belum** | Belum ada mekanisme backup |
| 21 | Kepatuhan UU PDP | 8 | **Sebagian** | Verifikasi publik hanya kolom aman; belum ada retensi log, masking, 2FA, akun personal sudah ada |

---

## 4. Part 5 — Manajemen Dokumen Elektronik

### 4.1 Konsep yang seharusnya terlihat di aplikasi

| Konsep Part 5 | Wujud di e-ARSIP | Status |
| :--- | :--- | :--- |
| Dokumen elektronik (dinamis, draf) | Data program, angkatan, peserta, nilai sebelum sertifikat terbit | **Ada** |
| Arsip elektronik (selesai, terkunci, bukti sah) | Baris `certificates` berstatus `aktif` + PDF + hash | **Ada, tetapi belum dinyatakan terkunci** |
| Konten / Structure / Context | PDF / layout sertifikat / metadata + audit | **Ada** |
| Born-digital | Seluruh sertifikat dibuat sistem | **Ada** |
| Digitized records | Belum ada alur unggah pindai + OCR | **Belum** |
| Media penyimpanan | Disk privat `storage/app/private` | **Ada**, belum ada nearline/offline |
| EDMS 7 karakteristik | Lihat §4.2 | **Sebagian** |

### 4.2 Tujuh karakteristik EDMS

| Karakteristik (Part 5) | Kondisi e-ARSIP | Gap yang bisa ditutup | Fitur usulan |
| :--- | :--- | :--- | :--- |
| 1. Check-in/check-out & version control | Sertifikat tidak diedit; template punya `versi`; reissue membentuk pengganti | Tidak ada penguncian saat edit; tidak ada riwayat versi file | `F5-VER-01` |
| 2. Workflow automation & monitoring | Reissue sudah berjenjang; status sertifikat terlihat | Tidak ada timeline tahapan, SLA, atau notifikasi | `F5-WF-01` |
| 3. Metadata indexing & full-text search | Filter multi-kolom | Teks isi PDF tidak terindeks | `F5-SRC-01` |
| 4. RBAC & keamanan berlapis | 2 peran + middleware | Tidak ada level klasifikasi dan izin view/download/print | `F5-RBAC-01` |
| 5. Immutable audit trail | Sudah kuat | Belum ada tampilan audit untuk pemilik arsip | `F5-AUD-01` |
| 6. Records declaration & retention schedule | Retensi sederhana | Belum ada deklarasi "official record" + JRA | `F5-REC-01` |
| 7. Backup, DR & redundancy | Belum ada | Tidak ada 3-2-1, off-site, restore drill | `F8-BKP-01` |

### 4.3 Fitur Part 5 yang layak masuk e-ARSIP

| ID | Fitur | Isi | Kompleksitas | Dampak akademik |
| :--- | :--- | :--- | :--- | :--- |
| **F5-VER-01** | Versi & kunci dokumen | Simpan versi sertifikat/template; larang edit saat `is_locked`; catat check-out/check-in | Sedang | Menjawab karakteristik 1 & 6 |
| **F5-WF-01** | Timeline alur | Riwayat tahapan per arsip: dibuat → diverifikasi → disahkan → inaktif | Sedang | Menjawab karakteristik 2 |
| **F5-SRC-01** | Pencarian teks | Ekstrak teks PDF ke `ocr_text`, index FTS5 SQLite | Tinggi | Menjawab karakteristik 3 |
| **F5-RBAC-01** | Izin granular | Level arsip + aksi view/download/print | Sedang | Menjawab karakteristik 4 & Part 8 |
| **F5-AUD-01** | Penampil audit | Halaman audit per arsip untuk admin/auditor | Rendah | Menjawab karakteristik 5 |
| **F5-REC-01** | Deklarasi arsip | Tombol "Sahkan sebagai arsip" → `is_locked=TRUE`, nomor resmi, hash | Rendah | Menjawab karakteristik 6 |

---

## 5. Part 6 — Perancangan & Implementasi Prototipe SIMAE

### 5.1 Lima modul materi vs e-ARSIP

| Modul materi (Part 6) | Padanan di e-ARSIP | Status | Catatan |
| :--- | :--- | :--- | :--- |
| 1. Master Klasifikasi & Retensi | `retention_policies` | **Sebagian** | Retensi ada, klasifikasi 3 level belum |
| 2. Workflow & Korespondensi | Reissue + penerbitan | **Sebagian** | Korespondensi surat belum ada |
| 3. Virtual Storage Hierarchy | — | **Belum** | Tidak ada kabinet/map/laci/lokasi fisik |
| 4. Layanan Pinjam & RBAC | Unduh sertifikat + RBAC 2 peran | **Sebagian** | Belum ada bon pinjam, level akses |
| 5. Monitoring & Penyusutan | Scheduler retensi + dashboard | **Sebagian** | Belum ada AP/AK, early warning, BA |

### 5.2 Non-functional requirements materi vs aplikasi

| NFR materi | Target materi | Kondisi e-ARSIP | Status |
| :--- | :--- | :--- | :--- |
| Integritas file (fixity) | SHA-256 saat dikunci, deteksi perubahan | SHA-256 dihitung saat terbit; diverifikasi saat unduh | **Sudah** |
| Immutable audit trail | INSERT/SELECT saja, tanpa UPDATE/DELETE | Trigger SQLite menolak UPDATE/DELETE | **Sudah** (SQLite) |
| Retrieval time | < 3 detik dengan full-text OCR | Filter SQL < 1 dtk (belum diukur), tanpa OCR | **Sebagian** |
| Enkripsi rahasia | At rest & in transit | HTTPS belum terpasang; disk belum dienkripsi | **Belum** |
| UU PDP | Pembatasan akses berbasis peran | View publik aman; belum ada retensi log & 2FA | **Sebagian** |

### 5.3 Skema database materi vs skema e-ARSIP

| Tabel materi (Part 6) | Padanan sekarang | Rekomendasi |
| :--- | :--- | :--- |
| `master_klasifikasi` | — | Buat `archive_classifications` (kode, nama, retensi aktif/inaktif, nasib akhir, level akses) |
| `virtual_folders` | — | Buat `virtual_folders` + `lokasi_fisik` |
| `records` | `certificates` | Tambah `classification_id`, `is_locked`, `access_level`, `folder_id`, `status_siklus` |
| `record_versions` | `certificate_templates.versi`, `certificates.replaced_by_id` | Buat `record_versions` untuk versi file/isi |
| `record_loans` | — | Buat `record_loans` (peminjam, batas waktu, status) |
| `berita_acara` | — | Buat `berita_acara` (jenis, nomor, tanggal, file scan, saksi, pengesah) |
| `audit_logs` | `audit_logs` | Sudah setara; pertimbangkan `aksi_kegiatan` VIEW/DOWNLOAD/PRINT/DENIED_ACCESS |

### 5.4 State machine records vs status e-ARSIP

**Materi:** `DRAFT → VERIFIED → ACTIVE_RECORD → INACTIVE_RECORD → PROPOSED_DISPOSE → DISPOSED / STATIC_ARCHIVE`,
dengan `is_locked` berubah `FALSE → TRUE` pada `ACTIVE_RECORD`.

**e-ARSIP sekarang:**

| Entitas | Status yang ada | Kekurangan |
| :--- | :--- | :--- |
| `certificates` | `aktif`, `dibatalkan`, `diganti` | Tidak ada `draft`, `inactive`, `disposed`, `static` |
| `enrollments` | `terdaftar`, `aktif`, `mengundurkan_diri`, `selesai`, `dibatalkan` | Bukan siklus arsip |
| `retention_policies` | aksi `arsipkan`, `cold_storage`, `hapus_lembut` | Tidak ada status per arsip |

**Usulan pemetaan tanpa merusak data lama:**

```text
certificates.status (tetap)      status_siklus (baru)
aktif                  ──►       ACTIVE_RECORD
diganti                ──►       DISPOSED (digantikan)
dibatalkan             ──►       DISPOSED (dibatalkan)
—                      ──►       INACTIVE_RECORD (setelah retensi aktif habis)
—                      ──►       STATIC_ARCHIVE (nasib akhir PERMANEN)
```

Tambahkan kolom `is_locked` dan `locked_at`; jangan menghapus status lama agar laporan dan
verifikasi publik tidak berubah.

### 5.5 Workflow materi yang bisa diadopsi

| Workflow Part 6 | Kondisi e-ARSIP | Fitur yang perlu dibuat |
| :--- | :--- | :--- |
| Penamaan file otomatis | `certificates/{tahun}/{nomor}.pdf` sudah otomatis | Tambahkan penamaan BA: `BA-{jenis}-{nomor}-{tahun}.pdf` |
| Penomoran dokumen otomatis | `{prefix}/{tahun}/{urut:04d}` sudah atomik | Perluas generator untuk nomor BA dan surat |
| 4 jenis jatuh tempo | Hanya retensi peserta | Tambahkan pemantauan sertifikat kedaluwarsa, kontrak, pinjaman |
| Status JRA 0–3 | Retensi langsung eksekusi | Tambahkan status perhitungan + indikator |
| Matriks akses SKKAAD | 2 peran | Tambahkan level arsip × peran |

### 5.6 Tiga layar UI materi vs aplikasi

| Layar materi | Padanan e-ARSIP | Status | Yang perlu ditambah |
| :--- | :--- | :--- | :--- |
| Executive Dashboard (AP, AK, early warning) | `dashboard.blade.php` — 4 angka | **Sebagian** | Kartu AP/AK + tabel jatuh tempo |
| Form Capture & Indexing | Form program/angkatan/peserta/sertifikat | **Sudah** (khusus sertifikat) | Field klasifikasi, lokasi fisik, checklist QC |
| Secure Document Viewer | Unduhan PDF biasa | **Belum** | Viewer + watermark + badge SHA-256 + tab audit + panel versi |

### 5.7 Negative testing materi vs test yang ada

| Skenario negatif materi | Test e-ARSIP | Status |
| :--- | :--- | :--- |
| Edit arsip `ACTIVE_RECORD` harus ditolak | Belum ada `is_locked`; tidak ada route edit sertifikat | **Belum sesuai materi** |
| Akses URL langsung ke arsip rahasia harus diblokir + diaudit | `RoleAccessTest`, `guest cannot access...` | **Sebagian** (belum per level arsip) |
| Pemusnahan tanpa BA harus terkunci | Belum ada BA | **Belum** |
| Manipulasi file harus terdeteksi hash | `download rejects pdf that does not match recorded hash` (v1.1) | **Sudah** |

### 5.8 Fitur Part 6 yang layak masuk

| ID | Fitur | Isi | Kompleksitas |
| :--- | :--- | :--- | :--- |
| **F6-KLS-01** | Master klasifikasi 3 level | Kode utama/sub/sub-sub + retensi + nasib akhir | Sedang |
| **F6-STR-01** | Hierarki penyimpanan | Kabinet → map → lembar + lokasi rak fisik | Sedang |
| **F6-LOAN-01** | Bon pinjam digital | Pinjam fisik/digital, batas waktu, out-guide | Sedang |
| **F6-MON-01** | Monitoring jatuh tempo | Status 0–3 per arsip + daftar temuan | Sedang |
| **F6-DASH-01** | Dashboard AP/AK | Rumus AP & AK + alert ambang | Rendah |
| **F6-VIEW-01** | Secure viewer | Watermark nama/IP/waktu, badge hash, tab audit | Sedang |
| **F6-BA-01** | Berita acara | Alih media, pindah, musnah + tanda tangan pejabat | Sedang |
| **F6-IMP-01** | Import & OCR | Unggah pindai 300 dpi, OCR, auto-rename | Tinggi |

---

## 6. Part 7 — Penyusutan Arsip

### 6.1 Tiga pilar vs kondisi aplikasi

| Pilar (Part 7) | Kondisi e-ARSIP | Gap |
| :--- | :--- | :--- |
| **Pemindahan** arsip inaktif ke unit kearsipan | `action = arsipkan` mengisi `archived_at` | Tidak ada unit tujuan, daftar pindah, BA |
| **Pemusnahan** arsip habis retensi | `action = hapus_lembut` (soft delete) | Tidak ada penilaian, usul musnah, BA, saksi |
| **Penyerahan arsip statis** | — | Tidak ada alur ANRI/LKD/LKPT |

### 6.2 JRA vs `retention_policies`

| Elemen JRA | Di e-ARSIP | Status |
| :--- | :--- | :--- |
| Jenis/series arsip | `programs` + jenis sertifikat | **Sebagian** |
| Retensi aktif | `retention_years` (satu angka) | **Sebagian** — tidak dipisah aktif/inaktif |
| Retensi inaktif | — | **Belum** |
| Nasib akhir (musnah/permanen/dinilai kembali) | `action` (arsipkan/cold/hapus) | **Berbeda makna** |
| Dasar hukum | — | **Belum** |
| Pengesahan pimpinan | — | **Belum** |

**Usulan:** jangan menambah kolom ke `retention_policies` yang sudah dipakai scheduler. Buat
`archive_classifications` dengan `retention_active_years`, `retention_inactive_years`,
`final_disposition` (MUSNAH / PERMANEN / DINILAI_KEMBALI), lalu hubungkan ke sertifikat.
`retention_policies` tetap berjalan untuk peserta sampai migrasi selesai.

### 6.3 Penilaian arsip (appraisal)

Materi membagi nilai guna primer (administrasi, hukum, keuangan, ilmiah) dan sekunder (kebuktian,
informasional, intrinsik). Padanan di e-ARSIP:

| Jenis arsip | Nilai primer | Nilai sekunder | Usulan nasib |
| :--- | :--- | :--- | :--- |
| Sertifikat pelatihan | Administrasi, kebuktian kompetensi | Informasional (riwayat lembaga) | **PERMANEN** atau minimal 10 tahun |
| Daftar hadir & nilai | Administrasi, hukum | Evidential | **Musnah** setelah 5–10 tahun |
| Berita acara penyusutan | Hukum | Evidential | **PERMANEN** |
| Bukti pembayaran pelatihan | Keuangan | — | **Musnah** setelah audit + 8 tahun |
| Dokumen peserta (KTP/KK) | Administrasi | — | **Musnah** sesuai UU PDP |

Fitur yang dibutuhkan: `F7-APR-01` — tabel penilaian per klasifikasi, bukan per berkas.

### 6.4 Prosedur yang bisa direplikasi di aplikasi

| Tahap materi | Fitur e-ARSIP |
| :--- | :--- |
| Daftar Arsip Usul Musnah | `disposition_requests` + item arsip |
| Penilaian panitia | status `dinilai` + catatan + nilai guna |
| Persetujuan pimpinan | approval berjenjang (admin/pimpinan), audit |
| Berita Acara + DPA | `berita_acara` + PDF yang dihasilkan sistem |
| Pemusnahan total | soft delete → hard delete hanya setelah BA terbit |
| Penyerahan statis | `static_handovers` + BA penyerahan |

### 6.5 Fitur Part 7

| ID | Fitur | Isi | Kompleksitas |
| :--- | :--- | :--- | :--- |
| **F7-JRA-01** | JRA per klasifikasi | Aktif/inaktif/nasib akhir + pengesahan | Sedang |
| **F7-APR-01** | Penilaian nilai guna | Kategori primer/sekunder per klasifikasi | Rendah |
| **F7-DIS-01** | Usul pindah/musnah | Daftar usul + approval + BA | Tinggi |
| **F7-MUS-01** | Pemusnahan terkendali | Kunci tombol hapus tanpa BA; hash bukti | Sedang |
| **F7-STA-01** | Penyerahan statis | Daftar arsip statis + BA penyerahan | Sedang |
| **F7-DPA-01** | Daftar Pertelaan Arsip | Ekspor DPA per unit/tahun | Sedang |

---

## 7. Part 8 — Pemeliharaan, Arsip Vital, & Keamanan Informasi

### 7.1 Preservation digital vs fisik

Materi menekankan lima faktor kerusakan fisik (fisika, biota, kimia, bencana, manusia). Untuk
arsip digital, padanannya:

| Faktor materi | Padanan digital | Kondisi e-ARSIP |
| :--- | :--- | :--- |
| Fisika (UV, suhu, RH) | Bit rot, media aus | Bergantung disk; tidak ada checksum berkala |
| Biota (rayap, jamur) | Malware/ransomware | Tidak ada antivirus/scan unggahan |
| Kimia (asam) | Format usang (obsolescence) | PDF/A belum diterapkan |
| Bencana | Server/DNS/database hilang | Backup belum ada |
| Manusia | Salah hapus, kebocoran | Audit ada; pembatasan akses belum |

**Fitur usulan:** `F8-PRS-01` pemeriksaan hash berkala (`certificates:verify-hashes`),
`F8-PRS-02` kebijakan format PDF/A, `F8-PRS-03` migrasi format terjadwal.

### 7.2 Arsip vital dan tiga lapis perlindungan

| Lapis (Part 8) | Padanan digital e-ARSIP | Status |
| :--- | :--- | :--- |
| **Duplikasi** | Salinan PDF ke media/lokasi lain | **Belum** |
| **Pemencaran (dispersal)** | Backup ke lokasi geografis berbeda | **Belum** |
| **Vaulting** | Penyimpanan khusus terenkripsi untuk arsip vital | **Belum** |

**Penandaan arsip vital di e-ARSIP:** tambahkan `is_vital` pada klasifikasi/sertifikat. Sertifikat
dan daftar nilai alumni adalah kandidat kuat. Fitur: `F8-VIT-01` penandaan + tampilan khusus +
backup prioritas.

### 7.3 Emergency plan (4 fase)

| Fase | Padanan teknis | Kondisi |
| :--- | :--- | :--- |
| Prevention | Backup, enkripsi, akses | Belum |
| Preparedness | Runbook, uji restore, kontak | Belum |
| Response | Mode pemeliharaan, komunikasi insiden | Belum |
| Recovery | Restore DB + storage, verifikasi hash | Belum |

Fitur: `F8-EMG-01` runbook + `F8-EMG-02` log insiden + `F8-EMG-03` uji restore terjadwal
(dokumen, bukan kode aplikasi).

### 7.4 CIA Triad

| Pilar | Kondisi e-ARSIP | Yang perlu ditambah |
| :--- | :--- | :--- |
| **Confidentiality** | RBAC 2 peran, verifikasi publik tanpa data pribadi | Level SKKAAD, watermark, no-download, 2FA |
| **Integrity** | SHA-256 + verifikasi unduh + audit append-only | Pemeriksaan berkala, versi dokumen, PDF/A |
| **Availability** | Server tunggal, tanpa backup | 3-2-1, restore drill, monitoring uptime |

### 7.5 Backup 3-2-1 dan UU PDP

| Ketentuan Part 8 | Status e-ARSIP | Tindakan |
| :--- | :--- | :--- |
| 3 salinan | Belum | Produksi + 2 backup |
| 2 media berbeda | Belum | SSD server + tape/object storage lintas penyedia |
| 1 lokasi off-site/air-gapped | Belum | Backup terpisah lokasi + terputus jaringan |
| Akun personal (bukan shared) | **Sudah** — setiap pengguna punya akun | Pertahankan; tambah larangan berbagi di SOP |
| 2FA untuk akses sensitif | Belum | `F8-PDP-01` |
| Pembatasan akses per unit | Sebagian | Level akses + pembatasan route |
| Retensi data pribadi & log | Sebagian | Kebijakan retensi `verification_logs` + `participants` |
| Pembuangan data terkendali | Sebagian | Soft delete tanpa BA; perlu pemusnahan ber-BA |

---

## 8. Backlog Gabungan yang Bisa Diolah

Kolom **Prioritas**: **Wajib** = menutup tuntutan Part 5–8 dan layak masuk MVP; **Sebaiknya** =
memperkuat; **Bisa** = pengembangan lanjutan. Kolom **Kompleksitas**: R/S/T.

| ID | Fitur | Part | Prioritas | Kompleksitas | Menyentuh tabel/route |
| :--- | :--- | :---: | :---: | :---: | :--- |
| F5-REC-01 | Deklarasi & kunci arsip (`is_locked`, `locked_at`, `locked_by`) | 5, 6 | Wajib | R | `certificates`, route verifikasi/unduh |
| F5-AUD-01 | Penampil audit per arsip | 5, 6, 8 | Wajib | R | `audit_logs`, admin |
| F5-RBAC-01 | Level akses arsip + izin view/download/print | 5, 6, 8 | Wajib | S | `users`, `certificates` |
| F6-KLS-01 | Master klasifikasi 3 level + JRA | 6, 7 | Wajib | S | tabel baru `archive_classifications` |
| F6-DASH-01 | Dashboard AP/AK + early warning | 6 | Wajib | R | `dashboard`, query agregat |
| F6-MON-01 | Status jatuh tempo 0–3 | 6, 7 | Wajib | S | klasifikasi + sertifikat |
| F6-VIEW-01 | Secure viewer + watermark + badge hash | 6, 8 | Wajib | S | route baru, `certificates` |
| F6-BA-01 / F7-MUS-01 | Berita acara + pemusnahan terkendali | 6, 7 | Wajib | T | tabel baru `berita_acara`, `disposition_requests` |
| F5-VER-01 | Versi & check-in/check-out | 5, 6 | Sebaiknya | S | tabel baru `record_versions` |
| F6-STR-01 | Hierarki penyimpanan + lokasi fisik | 6 | Sebaiknya | S | tabel baru `virtual_folders` |
| F6-LOAN-01 | Bon pinjam digital + out-guide | 6 | Sebaiknya | S | tabel baru `record_loans` |
| F6-WF-01 | Timeline alur & notifikasi jatuh tempo | 5, 6 | Sebaiknya | S | tabel baru `workflow_events` |
| F7-DIS-01 | Usul pindah/musnah + approval | 7 | Sebaiknya | T | `disposition_requests` |
| F7-STA-01 | Penyerahan arsip statis | 7 | Bisa | S | tabel baru `static_handovers` |
| F7-DPA-01 | Ekspor Daftar Pertelaan Arsip | 7 | Bisa | S | export XLSX/PDF |
| F8-VIT-01 | Penandaan arsip vital + backup prioritas | 8 | Sebaiknya | R | `certificates.is_vital` |
| F8-PDP-01 | 2FA untuk admin | 8 | Sebaiknya | S | auth |
| F8-PRS-01 | Pemeriksaan hash berkala | 8 | Sebaiknya | R | command + audit |
| F8-BKP-01 | Backup 3-2-1 + restore drill | 5, 8 | Wajib (ops) | S | deployment, bukan aplikasi |
| F5-SRC-01 / F6-IMP-01 | OCR + full-text search | 5, 6 | Bisa | T | `ocr_text`, FTS5 |
| F8-PRS-02 | PDF/A & migrasi format | 8 | Bisa | T | pipeline PDF |

**Catatan prioritas.** "Wajib (ops)" berarti tidak bisa dikerjakan di dalam aplikasi, tetapi tetap
wajib dibuktikan pada laporan sebagai bagian kepatuhan Part 8.

---

## 9. Usulan Arsitektur Data Tambahan

```mermaid
erDiagram
    archive_classifications ||--o{ certificates : mengklasifikasi
    archive_classifications ||--o{ virtual_folders : menaungi
    virtual_folders ||--o{ certificates : menyimpan
    certificates ||--o{ record_versions : memiliki
    certificates ||--o{ record_loans : dipinjam
    certificates ||--o{ disposition_items : diusulkan
    disposition_requests ||--o{ disposition_items : memuat
    disposition_requests ||--o{ berita_acara : menghasilkan
    certificates ||--o{ audit_logs : diaudit
```

| Tabel baru | Kolom inti | Alasan |
| :--- | :--- | :--- |
| `archive_classifications` | `kode`, `nama`, `level`, `parent_id`, `retention_active_years`, `retention_inactive_years`, `final_disposition`, `access_level` | Menggabungkan klasifikasi 3 level + JRA (Part 6–7) |
| `virtual_folders` | `classification_id`, `kode_kabinet`, `kode_laci`, `nama`, `lokasi_fisik` | Hierarki penyimpanan (Part 6) |
| `record_versions` | `certificate_id`, `nomor_versi`, `file_path`, `file_hash`, `ocr_text`, `status_check_out`, `created_by` | Version control (Part 5–6) |
| `record_loans` | `certificate_id`, `user_id`, `jenis_layanan`, `tanggal_pinjam`, `batas_kembali`, `status` | Layanan pinjam (Part 6) |
| `berita_acara` | `jenis`, `nomor_ba`, `tanggal`, `file_scan`, `saksi_hukum`, `saksi_pengawas`, `pejabat_pengesah` | Legalitas penyusutan (Part 6–7) |
| `disposition_requests` | `classification_id`, `jenis` (PINDAH/MUSNAH/SERAH), `status`, `diajukan_oleh`, `disetujui_oleh` | Usul penyusutan (Part 7) |
| `disposition_items` | `request_id`, `certificate_id`, `nilai_guna`, `keputusan` | Rincian arsip yang disusutkan (Part 7) |

**Kolom tambahan pada tabel yang sudah ada:**

| Tabel | Kolom | Tujuan |
| :--- | :--- | :--- |
| `certificates` | `classification_id`, `folder_id`, `is_locked`, `locked_at`, `locked_by`, `access_level`, `is_vital`, `status_siklus` | Deklarasi arsip, akses, vital |
| `users` | `access_level` | Batas akses maksimum |
| `audit_logs` | tidak berubah; gunakan `action` = `VIEW`, `DOWNLOAD`, `PRINT`, `DENIED_ACCESS` | Jejak akses (Part 6, 8) |
| `retention_policies` | dibiarkan; migrasi bertahap ke `archive_classifications` | Menghindari regresi scheduler |

---

## 10. Ruang Lingkup Realistis

### Paket A — MVP materi 5–8 (wajib, dapat dikerjakan di atas kode sekarang)

1. `archive_classifications` + seed contoh (sertifikat, daftar hadir, BA, kuitansi).
2. Kolom `certificates.is_locked`, `locked_at`, `access_level`, `is_vital`, `classification_id`.
3. Deklarasi arsip: saat sertifikat terbit → `ACTIVE_RECORD`, `is_locked=TRUE`.
4. Dashboard AP/AK + early warning (status 0–3) dari klasifikasi.
5. Secure viewer: watermark nama/IP/waktu + badge SHA-256 + tab audit.
6. Berita acara musnah + kunci tombol hapus tanpa BA.
7. Backup 3-2-1 pada panduan deployment + uji restore.

Paket ini menjawab 6 dari 7 karakteristik Part 5, 4 dari 5 modul Part 6, pilar pemusnahan Part 7,
dan confidentiality/integrity/availability Part 8 secara minimum.

### Paket B — penguatan (setelah keputusan)

- `record_versions` + check-in/check-out.
- `virtual_folders` + lokasi fisik.
- `record_loans` + out-guide.
- 2FA admin + audit tampilan.
- Pemeriksaan hash berkala + PDF/A.

### Paket C — lanjutan

- OCR + FTS5.
- `disposition_requests` berjenjang lengkap.
- Penyerahan arsip statis.
- DPA export.

**Yang tidak disarankan dikerjakan sekaligus:** OCR, enkripsi at-rest, dan multi-tenant. Ketiganya
mahal dan tidak mengubah nilai akademik inti.

---

## 11. Keterkaitan dengan Laporan Akademik

| Bagian laporan | Bahan dari dokumen ini |
| :--- | :--- |
| **BAB II Landasan Teori** | Ringkasan Part 5–8 (§1, §4–7); definisi EDMS, komponen arsip, JRA, appraisal, CIA, 3-2-1, UU PDP |
| **BAB III Analisa** | Peta status (§3) sebagai temuan gap; tabel lima modul (§5.1); state machine (§5.4) |
| **BAB III Perancangan** | ERD tambahan (§9), use case baru dari backlog (§8), rancangan UI (viewer, dashboard AP/AK) |
| **BAB III Implementasi** | Fitur Paket A (§10) + bukti test negatif (§5.7) |
| **BAB III Pengujian** | Skenario negatif Part 6: edit arsip terkunci, akses level, musnah tanpa BA, manipulasi hash |
| **Lampiran** | Tabel JRA contoh, matriks SKKAAD, checklist backup 3-2-1 |

**Tiga tabel yang paling kuat untuk laporan:**

1. **Tabel kepatuhan** (§3) — menunjukkan gap secara jujur.
2. **Tabel JRA e-ARSIP** — jenis arsip × retensi aktif × inaktif × nasib akhir.
3. **Tabel matriks akses** — level arsip × peran (Publik, Staf, Admin, Pimpinan).

**Kalimat tesis yang bisa dipakai:** "e-ARSIP tidak dibangun sebagai CRUD sertifikat, melainkan
sebagai EDMS terbatas yang menerapkan prinsip fixity, immutable audit, retensi, dan pemisahan tugas;
materi Part 5–8 dipakai sebagai kerangka evaluasi, dan gap yang tersisa diisi melalui roadmap
klasifikasi, deklarasi arsip, serta penyusutan berita acara."

---

## 12. Keputusan yang Perlu Diambil Sebelum Implementasi

| # | Pertanyaan | Mengapa penting | Target |
| :---: | :--- | :--- | :--- |
| 1 | Apakah e-ARSIP akan menambah **jenis arsip** selain sertifikat (daftar hadir, BA, kuitansi, surat)? | Menentukan apakah `records` generik atau tetap `certificates` | Sprint materi 1 |
| 2 | Apakah JRA memakai **satu angka retensi** atau pisah aktif/inaktif? | Mengubah skema klasifikasi dan scheduler | Sprint materi 1 |
| 3 | Siapa yang berwenang **mengesahkan JRA** dan **menandatangani BA**? | Menentukan alur approval dan role baru | Sprint materi 1 |
| 4 | Apakah arsip perlu **level kerahasiaan**? | Menentukan RBAC granular dan watermark | Sprint materi 1 |
| 5 | Apakah sertifikat berstatus **PERMANEN** atau punya masa musnah? | Menentukan nasib akhir di JRA | Sprint materi 1 |
| 6 | Apakah pemusnahan boleh **hard delete** setelah BA, atau tetap soft delete? | Menentukan kebijakan retensi dan audit | Sprint materi 2 |
| 7 | Apakah perlu **OCR/full-text** pada fase ini? | Mahal; hanya jika dosen menuntut retrieval <3 dtk | Sprint materi 3 |
| 8 | Apakah **TTE** (bukan gambar tanda tangan) menjadi syarat legal? | Menentukan integrasi BSrE/PSrE | Sprint materi 3 |

---

## 13. Bukti Implementasi Saat Ini

| Klaim | Berkas |
| :--- | :--- |
| Hash SHA-256 saat terbit | `app/Services/CertificateIssuer.php` |
| Verifikasi hash saat unduh | `app/Http/Controllers/AdminCertificateController.php` |
| Audit append-only | `database/migrations/2026_10_19_000017_create_views_and_indexes.php` |
| Audit mutasi operasional | `app/Http/Controllers/TrainingController.php` |
| Retensi & scheduler | `app/Console/Commands/ArchiveAlumni.php`, `routes/console.php` |
| Kebijakan retensi | `app/Http/Controllers/RetentionPolicyController.php` |
| Status sertifikat | `app/Enums/CertificateStatus.php` |
| Pemisahan tugas reissue | `app/Services/CertificateReissueService.php` |
| View publik tanpa data pribadi | `v_public_certificate` |
| Test negatif hash & akses | `tests/Feature/CertificateIssuanceTest.php`, `tests/Feature/RoleAccessTest.php` |
| Rancangan PRD & data | `docs/prd/PRD_e-ARSIP.md`, `docs/prd/DATABASE_DESIGN_ERD.md` |
