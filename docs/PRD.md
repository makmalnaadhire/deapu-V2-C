# PRD Eksekusi: DEAPU (Dasbor Evaluasi Aksesibilitas, Performa, dan Usability)

**Konteks:** Aplikasi web skripsi S1 Sistem Informasi — Evaluasi Portal Layanan Publik Kawasan Penyangga IKN (Kab. PPU, Kab. Kutai Kartanegara, Kota Balikpapan, Kota Samarinda).
**Status Dokumen:** Execution-Ready Spec v1.0 (Seluruh keputusan terbuka telah dikunci sebagai *default v1*).

---

## 1. Keputusan Terkunci (v1 Defaults)

Agar agen pengembang tidak berasumsi sendiri, aturan berikut bersifat mengikat untuk v1:
1. **Aturan Tingkatan Prioritas:** Menggunakan metode **Tertil** pada masing-masing kelompok peringkat yang diurutkan menurun berdasarkan IPP (`ceil(n/3)` teratas = Tingkatan 1 *Sangat Mendesak*, tengah = Tingkatan 2 *Menengah*, sisanya = Tingkatan 3 *Pemeliharaan*). Metode disimpan terisolasi di `PriorityService` agar mudah diganti bila diperlukan.
2. **Pemisahan Peringkat:** Daftar peringkat **wajib dipisah menjadi dua tab/kelompok**:
   - Kelompok A: **Portal Utama** (`disurvei = true`) — dinilai menggunakan **IPP Penuh (3 dimensi)**.
   - Kelompok B: **Perangkat Daerah** (`disurvei = false`) — dinilai menggunakan **IPP Teknis (2 dimensi)**.
3. **Jalur Survei Usability:** Keduanya dibangun (Formulir Publik bertoken `/survei/{token}` + Impor CSV untuk data eksternal/Google Forms).
4. **Status `perlu_tinjau` (Needs Review):** Tidak masuk perhitungan Indeks Aksesibilitas (IA); hanya disimpan di `raw_findings` untuk tampilan rincian dan antrean Verifikasi Manual.
5. **Validasi 5 Halaman per Situs:** CRUD memperbolehkan penambahan halaman bertahap (maksimal 5 halaman: 1 `beranda` + 4 `layanan`). Peringatan muncul pada halaman Snapshot jika ada situs aktif dengan `< 5` halaman, tetapi tidak memblokir penyimpanan CRUD.
6. **Impor Lighthouse v1:** Wajib mendukung templat CSV baku. *Parser* JSON mentah Lighthouse bersifat opsional (dikerjakan hanya setelah seluruh fitur utama dan 10 tes *black-box* lulus).

---

## 2. Tech Stack & Arsitektur

- **Backend:** PHP 8.3+, Laravel stabil terbaru (minimal Laravel 11), arsitektur Monolit MVC + Service Layer.
- **Database:** MySQL 8 / MariaDB (lokal via Laragon/Herd); **SQLite in-memory** untuk `phpunit.xml` agar pengujian otomatis cepat dan terisolasi.
- **Frontend:** Blade + Tailwind CSS + Alpine.js + Chart.js.
- **Autentikasi:** Laravel Breeze (Blade stack) dengan modifikasi RBAC (`peneliti`, `pengelola`).
- **Impor/Ekspor:** `league/csv` atau `maatwebsite/excel` (CSV/XLSX) + `barryvdh/laravel-dompdf` (PDF).
- **Statistik:** `StatisticsService` (PHP murni + `markrogoyski/math-php` untuk distribusi p-value) + fitur ekspor dataset mentah siap-SPSS/JASP.
- **Testing:** Pest PHP atau PHPUnit (Unit + Feature Tests).

### Service Layer Wajib (`app/Services/`)
1. `UrlNormalizer.php` — Normalisasi URL halaman (lowercase host, hapus query/fragment opsional, hapus trailing slash) untuk pencocokan impor.
2. `SelectorNormalizer.php` — Normalisasi CSS selector untuk deduplikasi.
3. `ImportService.php` — Parsing & validasi per baris untuk Audit, Lighthouse, dan Survei (menghasilkan objek pratinjau sebelum simpan).
4. `DeduplicationService.php` — Pembentukan `unique_issues` (union set lintas 3 alat).
5. `IndexCalculator.php` — **Pure functions tanpa query DB** untuk seluruh rumus (IA, IP, SUS, IU, IPP, IPP Teknis).
6. `PriorityService.php` — Pengurutan, peringkat, dan klasifikasi Tingkatan (Tertil).
7. `VerificationService.php` — Sampling acak ±10% deterministik berbasis *seed* (`\Random\Engine\Mt19937`).
8. `StatisticsService.php` — Wilcoxon, Kruskal-Wallis, Kendall W, Spearman, korelasi butir-total, Alfa Cronbach.
9. `ReportService.php` — Generator PDF, XLSX/CSV, dan dataset SPSS/JASP.

---

## 3. Skema Basis Data (14 Tabel, `snake_case`)

1. **`users`**: `id`, `name`, `email` (unique), `password`, `role` (`enum: peneliti, pengelola`), `is_active` (bool, default true), `timestamps`.
2. **`regions`**: `id`, `kode` (unique: `PPU`, `KUKAR`, `BPN`, `SMD`), `nama`, `timestamps`.
3. **`institutions`**: `id`, `region_id` (FK), `nama`, `jenis` (`pemda`/`perangkat_daerah`), `timestamps`.
4. **`websites`**: `id`, `institution_id` (FK), `url`, `jenis` (`portal_utama`/`perangkat_daerah`), `disurvei` (bool, default false), `survey_token` (string 32, unique, nullable), `status` (`aktif`/`gagal_dimuat`, default `aktif`), `alasan_status` (text, nullable), `tanggal_cek` (date, nullable), `timestamps`.
5. **`pages`**: `id`, `website_id` (FK), `url`, `url_norm` (string, indexed), `tipe` (`beranda`/`layanan`), `urutan` (tinyint 1–5), `timestamps`. Unique: `(website_id, urutan)`.
6. **`audit_imports`**: `id`, `alat` (`axe`/`wave`/`equal_access`/`gabungan`), `nama_berkas`, `jumlah_valid` (int), `jumlah_ditolak` (int), `user_id` (FK), `timestamps`.
7. **`raw_findings`**: `id`, `audit_import_id` (FK), `page_id` (FK), `alat` (`axe`/`wave`/`equal_access`), `rule_id`, `kriteria_wcag`, `level` (`A`/`AA`/`AAA`/`lainnya`), `dampak` (nullable), `selector` (text), `selector_norm` (string 255), `tipe` (`pelanggaran`/`perlu_tinjau`), `deskripsi` (text, nullable), `is_counted` (bool — true hanya jika `level` in `[A, AA]` dan `tipe == pelanggaran`), `unique_issue_id` (FK nullable), `timestamps`.
8. **`unique_issues`**: `id`, `page_id` (FK), `kriteria_wcag`, `selector_norm` (string 255), `terdeteksi_axe` (bool), `terdeteksi_wave` (bool), `terdeteksi_equal_access` (bool), `timestamps`. **Unique index:** `(page_id, kriteria_wcag, selector_norm)`.
9. **`manual_verifications`**: `id`, `unique_issue_id` (FK), `alat_sampel` (`axe`/`wave`/`equal_access`), `hasil` (`menunggu`/`benar_masalah`/`positif_palsu`, default `menunggu`), `catatan` (text, nullable), `user_id` (FK nullable), `seed` (bigint), `timestamps`.
10. **`lighthouse_runs`**: `id`, `page_id` (FK), `perangkat` (`seluler`/`komputer`), `percobaan` (tinyint 1–3), `skor` (double), `fcp_s` (double), `lcp_s` (double), `tbt_ms` (double), `cls` (double), `versi` (string), `tanggal_uji` (date), `timestamps`. **Unique index:** `(page_id, perangkat, percobaan)`.
11. **`survey_responses`**: `id`, `website_id` (FK), `sumber` (`form`/`impor`), `perangkat` (`seluler`/`komputer`), `tugas1` (bool), `tugas2` (bool), `tugas3` (bool), `is_valid` (bool, default true), `alasan_tidak_valid` (string, nullable), `created_at` (timestamp — **DILARANG** menyimpan nama, email, atau IP).
12. **`survey_answers`**: `id`, `survey_response_id` (FK), `instrumen` (`nielsen`/`sus`), `nomor_butir` (tinyint: 1–18 untuk nielsen, 1–10 untuk sus), `nilai` (tinyint 1–5).
13. **`index_snapshots`**: `id`, `nama`, `w_a` (double), `w_p` (double), `w_u` (double), `catatan_peringatan` (json, nullable), `dibuat_oleh` (FK users), `timestamps`.
14. **`website_scores`**: `id`, `snapshot_id` (FK), `website_id` (FK), `nilai_akses_mentah` (double), `ia` (double), `ip` (double), `iu` (double, nullable), `ipp` (double), `jenis_ipp` (`penuh`/`teknis`), `peringkat` (int), `tingkatan` (tinyint 1–3), `timestamps`.

---

## 4. Kontrak Impor & Algoritma Deterministik

### 4.1 Templat CSV Baku
1. **Audit Aksesibilitas (`audit_template.csv`):**
   - Header wajib: `url_halaman,alat,rule_id,kriteria_wcag,level,dampak,selector_elemen,deskripsi,tipe`
   - Nilai valid: `alat` ∈ `{axe, wave, equal_access}`; `tipe` ∈ `{pelanggaran, perlu_tinjau}`; `level` ∈ `{A, AA, AAA, lainnya}`.
   - Baris dengan kolom wajib kosong (`url_halaman`, `alat`, `selector_elemen`, `tipe`) atau `url_halaman` tidak cocok dengan tabel `pages` ditolak per baris (tidak menggagalkan baris valid lainnya).
   - Baris `level` AAA / kosong / tanpa `kriteria_wcag` disimpan dengan `is_counted = false`.
2. **Performa Lighthouse (`lighthouse_template.csv`):**
   - Header wajib: `url_halaman,perangkat,percobaan,skor_performa,fcp_s,lcp_s,tbt_ms,cls,versi_lighthouse,tanggal_uji`
   - Nilai valid: `perangkat` ∈ `{seluler, komputer}`; `percobaan` ∈ `{1, 2, 3}`; `skor_performa` ∈ `[0, 100]`.
   - Jika halaman memiliki `< 3` percobaan, tampilkan peringatan, hitung median dari percobaan yang tersedia.
3. **Survei Usability (`survey_template.csv`):**
   - Header wajib: `url_situs,perangkat,tugas1,tugas2,tugas3,n1,n2,n3,n4,n5,n6,n7,n8,n9,n10,n11,n12,n13,n14,n15,n16,n17,n18,sus1,sus2,sus3,sus4,sus5,sus6,sus7,sus8,sus9,sus10`
   - Validasi: Seluruh 28 butir (`n1..n18`, `sus1..sus10`) wajib integer `1..5`. Jika ada 1 butir kosong atau di luar rentang, simpan/catat sebagai `is_valid = false` (ditolak dari kalkulasi) dan tampilkan ringkasan jumlah valid vs ditolak.

### 4.2 Normalisasi CSS Selector (`SelectorNormalizer`)
Urutan transformasi deterministik:
1. `trim()` dan ubah ke `lowercase`.
2. Rapikan spasi berlebih (`/\s+/` → satu spasi), rapikan spasi di sekitar kombinator (`>`, `+`, `~`).
3. Hapus pseudo-class posisi yang tidak stabil: `:nth-child(...)`, `:nth-of-type(...)`, `:first-child`, `:last-child`.
4. Potong maksimal 255 karakter (atau simpan hash jika melebihi batas indeks unik, namun pertahankan string ternormalisasi <= 255 char untuk kasus umum).

### 4.3 Rumus Inti & Aturan Presisi (`IndexCalculator`)
- **Presisi:** Semua kalkulasi internal memakai *floating point* presisi penuh (`double`). Pembulatan **1 angka desimal** (`round($val, 1, PHP_ROUND_HALF_UP)` di PHP; `Math.round((val + Number.EPSILON) * 10) / 10` di JS) **hanya dilakukan saat tampilan UI / ekspor**, dengan format desimal koma Bahasa Indonesia (`33,2`).
- **Indeks Aksesibilitas (IA):**
  - `x` per situs = rata-rata jumlah `unique_issues` (yang berasal dari `is_counted = true`) per halaman aktif situs tersebut.
  - `min` dan `max` dihitung dari seluruh situs berstatus `aktif` dalam snapshot (situs `gagal_dimuat` wajib dikecualikan).
  - `IA = ((max - x) / (max - min)) * 100`.
  - *Edge case:* Jika `max == min`, `IA = 100.0` dan simpan pesan peringatan di `index_snapshots.catatan_peringatan`.
- **Indeks Performa (IP):**
  - Untuk tiap halaman dan perangkat, hitung median dari skor percobaan (1–3).
  - `S_seluler` = rata-rata median seluler seluruh halaman situs; `S_komputer` = rata-rata median komputer seluruh halaman situs.
  - `IP = (S_seluler + S_komputer) / 2`.
- **Indeks Usability (IU):**
  - Per responden valid: `SUS = 2.5 * (sum(b_ganjil - 1) + sum(5 - b_genap))`.
  - `SUS_bar` = rata-rata skor SUS seluruh responden valid portal tersebut.
  - `N_bar` = rata-rata seluruh jawaban `n1..n18` dari responden valid portal tersebut.
  - `IU = (SUS_bar + ((N_bar - 1) / 4) * 100) / 2`.
- **Indeks Prioritas Perbaikan (IPP):**
  - Default bobot setara: `w_a = 1/3`, `w_p = 1/3`, `w_u = 1/3` (pecahan eksak, bukan `0.33`).
  - `IPP = w_a * (100 - IA) + w_p * (100 - IP) + w_u * (100 - IU)`.
  - `IPP_Teknis = 0.5 * (100 - IA) + 0.5 * (100 - IP)` (otomatis untuk `disurvei = false`).

### 4.4 Algoritma Slider Simulasi Bobot (`resources/js/ipp.js`)
- Simpan bobot dalam bilangan bulat `0..100` dengan langkah `5` (`wA_int`, `wP_int`, `wU_int`), syarat invarian: `wA_int + wP_int + wU_int === 100`.
- Saat pengguna menggeser satu slider (mis. `A`), hitung selisih `delta = newA - oldA`. Kurangi `delta` dari dua slider lain secara bergantian/proporsional dengan batas `[0, 100]` sehingga jumlah selalu tepat `100`.
- Preset wajib:
  - Setara (`1/3, 1/3, 1/3` — mode pecahan eksak)
  - Dominan Aksesibilitas (`0.60 / 0.20 / 0.20`)
  - Dominan Performa (`0.20 / 0.60 / 0.20`)
  - Dominan Usability (`0.20 / 0.20 / 0.60`)
- Hitung ulang IPP, peringkat baru, dan delta peringkat (`Δ = peringkat_awal - peringkat_simulasi`) langsung di klien tanpa reload.

---

## 5. Daftar Rute, Peran, & Kebutuhan Non-Fungsional

- **Otorisasi ketat:** Middleware `role:peneliti` mengembalikan HTTP **403 Forbidden** jika diakses `pengelola`.
- **Rute Publik:** `/survei/{token}` (tanpa login; wajib menampilkan lembar persetujuan & cek kriteria usia ≥ 17 tahun dan berkepentingan; bila tidak memenuhi kriteria, tolak pengiriman dengan pesan ramah).
- **Rute Login (`peneliti` & `pengelola`):** `/dashboard`, `/prioritas`, `/simulasi`, `/situs/{website}`, `/laporan`, `/metodologi`.
- **Rute Khusus `peneliti`:** `/kelola/*` (wilayah, instansi, situs, halaman), `/impor/{jenis}` (`audit`, `lighthouse`, `survei`), `/verifikasi`, `/statistik`, `/snapshot`, `/pengguna`.
- **WCAG 2.1 AA (NF-01 — WAJIB):**
  - Kontras warna teks/tombol ≥ 4,5:1 (hindari abu-abu pucat `text-gray-400` pada latar putih).
  - Setiap `<canvas>` Chart.js wajib disertai tombol toggle atau tabel HTML aksesibel (`<table>` dengan `<caption>`, `<thead>`, `scope="col"`).
  - Navigasi penuh keyboard, *skip-to-content link*, `aria-label` pada seluruh input/slider, dan indikator fokus yang jelas.
- **Bahasa UI:** 100% Bahasa Indonesia baku, format angka koma (`66,7`).

---

## 6. Kriteria Lulus Otomatis (10 Skenario Black-Box)

Seluruh skenario berikut wajib ada dalam *automated test suite* (`tests/Unit` & `tests/Feature`) menggunakan fixture di `tests/fixtures/`:
1. **Deduplikasi (Feature):** 2 alat lapor pelanggaran A/AA identik pada halaman+elemen sama + 1 alat lapor pelanggaran lain → tersimpan tepat 2 `unique_issues`.
2. **IA (Unit):** Rata-rata masalah `18, 42, 6` → IA = `66,7`; `0,0`; `100,0`. Plus uji `max == min` → `100,0`.
3. **IP (Unit):** Median seluler `60`, komputer `80` → IP = `70,0`.
4. **SUS Ekstrem (Unit):** Ganjil `5` & genap `1` → `100,0`; sebaliknya → `0,0`.
5. **IU (Unit):** SUS `62,5`, rerata Nielsen `3,6` → IU = `63,8`.
6. **IPP Setara (Unit):** IA `66.6666667`, IP `70.0`, IU `63.75`, bobot `1/3` → IPP = `33,2`.
7. **IPP Teknis (Unit + Feature):** IA `66.6666667`, IP `70.0`, `disurvei = false` → IPP Teknis = `31,7`.
8. **Simulasi Bobot (Unit PHP + Tes JS `ipp.js`):** Data skenario 6 dengan bobot `0,2 / 0,6 / 0,2` → IPP = `31,9`.
9. **Validasi Survei Tidak Lengkap (Feature):** CSV survei dengan baris kosong → baris tidak lengkap ditolak dari kalkulasi, peringatan tampil, jumlah responden valid tercatat akurat.
10. **Situs Gagal Dimuat & Ekspor (Feature):** Situs `gagal_dimuat` tetap tercatat, dikecualikan dari min-max/peringkat tanpa error, dan ekspor PDF/XLSX berhasil mengembalikan status 200 dengan file valid.
11. **Tes Tambahan Wajib:** Pengelola mengakses `/impor/audit` atau `/kelola/situs` → HTTP `403`.