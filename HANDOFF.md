# HANDOFF.md — Dokumen Serah Terima Proyek DEAPU

**Nama Aplikasi:** DEAPU (*Dasbor Evaluasi Aksesibilitas, Performa, dan Usability*)  
**Konteks:** Aplikasi Web Skripsi S1 Sistem Informasi — Evaluasi Portal Layanan Publik Kawasan Penyangga IKN (`PPU`, `KUKAR`, `BPN`, `SMD`)  
**Sumber Kebenaran Tunggal:** `docs/PRD.md` & `AGENTS.md`  
**Status Proyek:** Seluruh 6 Fase Implementasi (Fase 1–Fase 6) **SELESAI** — 10/10 skenario uji *black-box* + tes otorisasi RBAC berstatus **LULUS**.  
**Tanggal Serah Terima:** 16 Desember 2026

---

## 1. Arsitektur Aplikasi DEAPU

### 1.1 Tech Stack & Versi Terpasang
| Lapisan | Teknologi & Versi | Catatan |
| :--- | :--- | :--- |
| **Backend** | PHP `8.2.12` (XAMPP lokal; `composer.json` `^8.2`), **Laravel `12.77.0`** | Arsitektur Monolit MVC + Service Layer (`app/Services/`). |
| **Autentikasi & RBAC** | **Laravel Breeze `2.4.3`** (Blade stack) | Dimodifikasi dengan peran `peneliti` & `pengelola`, status `is_active`, serta middleware `EnsureUserHasRole` (HTTP `403`) & `EnsureUserIsActive`. |
| **Frontend** | Blade + **Tailwind CSS `3.1+`** + **Alpine.js `3.4+`** + **Chart.js** + **Vite `7.3.8`** | 100% Bahasa Indonesia, patuh **WCAG 2.1 Level AA** (`lang="id"`, *skip-to-content*, kontras ≥ 4,5:1, tabel data alternatif pada setiap `<canvas>`). |
| **Database** | MySQL 8 / MariaDB 10.4+ (`.env.example`), SQLite lokal (`.env`), **SQLite `:memory:`** (`phpunit.xml`) | 14 tabel domain (`snake_case`) + tabel infrastruktur Laravel. |
| **Impor/Ekspor** | `league/csv` (`9.29.1`), `barryvdh/laravel-dompdf` (`3.1.2`), `SimpleXlsxBuilder` (OpenXML `.xlsx` murni) | Ekspor PDF, Excel `.xlsx` 4 lembar kerja, CSV UTF-8 BOM, dan dataset siap SPSS/JASP. |
| **Statistik** | `markrogoyski/math-php` (`2.13.0`) + PHP murni | Distribusi `StandardNormal`, `ChiSquared`, `StudentT` untuk p-value. |
| **Testing** | **PHPUnit `11.5`** (`php artisan test`) + **Node Test Runner** (`npm test` pada Node `v26.14.0`) | 67 tes PHP (817 *assertions*) + 5 tes JS (`tests/js/ipp.test.mjs`). |

### 1.2 Pola Arsitektur & Service Layer (`app/Services/` & `app/Support/`)
Seluruh logika bisnis dan komputasi matematis diisolasi dari Controller agar mudah diuji dan diaudit:

1. **`app/Services/UrlNormalizer.php`** — Menormalisasi URL halaman (lowercase scheme & host, hapus port bawaan `:80`/`:443`, rapikan slash ganda, hapus trailing slash, opsi hapus query/fragment) untuk pencocokan impor ke `pages.url_norm`.
2. **`app/Services/SelectorNormalizer.php`** — 4 langkah deterministik PRD 4.2: `trim()` + `lowercase`, rapikan spasi & kombinator (`>`, `+`, `~` tanpa merusak `[attr~="..."]`), hapus pseudo-class posisi (`:nth-child(...)`, `:nth-of-type(...)`, `:first-child`, `:last-child`), dan batasi ≤ 255 karakter dengan hash SHA-256 deterministik bila melebihi batas.
3. **`app/Services/ImportService.php`** — Parsing & validasi per baris untuk 3 templat CSV baku (`audit_template.csv`, `lighthouse_template.csv`, `survey_template.csv`) dengan dukungan UTF-8 BOM & pemisah `,`/`;`. Menyediakan tahap pratinjau (`preview*`) sebelum simpan transaksional (`commit*`), penolakan per baris tanpa menggagalkan baris valid, peringatan otomatis Lighthouse `< 3` percobaan, dan pencatatan `is_valid = false` untuk survei tidak lengkap/di luar `1..5`.
4. **`app/Services/DeduplicationService.php`** — Menerapkan aturan `is_counted` (`true` hanya jika `level ∈ {A, AA}`, `tipe == pelanggaran`, dan `kriteria_wcag` terisi) serta membentuk union set `unique_issues` lintas `axe`, `wave`, dan `equal_access` secara transaksional.
5. **`app/Services/IndexCalculator.php`** — **Pure functions tanpa query basis data** dalam presisi `double` penuh untuk seluruh rumus PRD 4.3:
   - `IA = ((max - x) / (max - min)) * 100` (*edge case* `max == min` → `100.0` + peringatan).
   - `IP = (S_seluler + S_komputer) / 2` (berbasis median 1–3 percobaan per halaman/perangkat).
   - `SUS = 2.5 * (sum(b_ganjil - 1) + sum(5 - b_genap))` dan `IU = (SUS_bar + ((N_bar - 1) / 4) * 100) / 2`.
   - `IPP = w_a * (100 - IA) + w_p * (100 - IP) + w_u * (100 - IU)` (bobot default pecahan eksak `1/3`, bukan `0.33`).
   - `IPP_Teknis = 0.5 * (100 - IA) + 0.5 * (100 - IP)` (otomatis untuk `disurvei = false`).
6. **`app/Services/PriorityService.php`** — Mengisolasi klasifikasi **Tertil** (`ceil(n/3)` teratas = Tingkatan 1 *Sangat Mendesak*, `ceil(2n/3)` = batas Tingkatan 2 *Menengah*, sisanya = Tingkatan 3 *Pemeliharaan*), memisahkan peringkat **Kelompok A (Portal Utama — IPP Penuh)** dan **Kelompok B (Perangkat Daerah — IPP Teknis)**, mengecualikan situs `gagal_dimuat` dari min–max & peringkat, serta menyimpan `index_snapshots` & `website_scores`.
7. **`app/Services/VerificationService.php`** — Sampling acak ±10% (`max(1, ceil(n * 0.10))`) deterministik per alat menggunakan `\Random\Engine\Mt19937` + `seed`, pencatatan hasil manual (`benar_masalah`/`positif_palsu`), metrik Ketepatan (*Precision*) per alat, serta Cakupan kriteria WCAG 2.1 Level A+AA (vs union & vs 50 kriteria baku).
8. **`app/Services/StatisticsService.php`** — Implementasi uji **Wilcoxon bertanda**, **Kruskal-Wallis H**, **Kendall W**, **Spearman ρ** (+ peringatan eksplisit bila `n < 10`), **Korelasi Butir-Total Terkoreksi**, dan **Alfa Cronbach (`≥ 0,70`)** dengan penyelarasan arah butir genap SUS (`6 - nilai`).
9. **`app/Services/ReportService.php`** — Generator laporan **PDF** (DomPDF: ringkasan dasbor, peringkat 2 kelompok, situs `gagal_dimuat`, rincian per situs, dan simulasi 4 preset bobot), **Excel `.xlsx`** (4 lembar kerja), **CSV ringkasan**, dan **Dataset Siap SPSS/JASP** (situs & butir survei tanpa PII).
10. **Kelas Pendukung (`app/Support/`):**
    - `NumberFormatter.php` — Pembulatan 1 angka desimal (`PHP_ROUND_HALF_UP`) + format koma Bahasa Indonesia (`33,2`) khusus lapisan tampilan/ekspor.
    - `SimpleXlsxBuilder.php` — Pembangun OpenXML `.xlsx` standar ISO/IEC 29500 (otomatis memakai `ZipArchive` bila `ext-zip` aktif, atau PKZIP murni berbasis `zlib` bila `ext-zip` belum aktif di `php.ini`).
11. **Modul Klien (`resources/js/ipp.js` & `resources/js/app.js`):**
    - Rumus `calculateIPP` & `calculateIPPTeknis` yang paritas penuh dengan `IndexCalculator.php`, 4 preset wajib, algoritma auto-balance 3 slider integer `0..100` langkah `5` (`wA + wP + wU === 100`), pemeringkatan Tertil, dan delta `Δ = peringkat_awal - peringkat_simulasi` tanpa reload.

### 1.3 Keputusan & Aturan Kerja yang Terkunci
- **Presisi Ganda:** Seluruh skor disimpan di database dalam tipe `double` presisi penuh; pembulatan 1 desimal `HALF_UP` berkoma hanya terjadi di tampilan UI & ekspor laporan.
- **Privasi Survei Anonim:** Tidak ada kolom/input/log nama, email, telepon, maupun alamat IP responden pada fitur survei publik maupun impor survei.
- **Kepatuhan WCAG 2.1 AA (NF-01):** Seluruh 59 berkas Blade (termasuk templat paginasi kustom `resources/views/vendor/pagination/tailwind.blade.php` dan view Breeze `auth/*` & `profile/*`) menggunakan `lang="id"`, *skip-to-content link*, hierarki heading berurutan dari `<h1>`, kontras ≥ 4,5:1, label eksplisit/`aria-label`, dan tabel HTML alternatif (`<caption>`, `<thead>`, `scope="col"`) untuk setiap grafik Chart.js.

---

## 2. Daftar Route & Fitur yang Sudah Jadi

### 2.1 Rute Publik (Tanpa Login)
| Method | URI | Nama Route | Controller / Fitur |
| :--- | :--- | :--- | :--- |
| `GET` | `/` | `beranda` | Halaman sambutan DEAPU berbahasa Indonesia. |
| `GET` | `/survei/{token}` | `survei.publik.show` | Formulir Survei Publik anonim responsif `360px`: Lembar Persetujuan → Cek Kriteria (usia ≥ 17 & berkepentingan) → Perangkat → 3 Skenario Tugas → 18 Butir Nielsen → 10 Butir SUS. |
| `POST` | `/survei/{token}` | `survei.publik.store` | Validasi kriteria (menolak ramah tanpa menyimpan bila tidak memenuhi) & penyimpanan anonim 28 butir jawaban. |
| `GET/POST` | `/login`, `/register`, `/forgot-password`, `/reset-password/{token}`, `/logout` | `routes/auth.php` | Autentikasi Breeze berbahasa Indonesia + penolakan akun `is_active = false` di `LoginRequest`. |

### 2.2 Rute Login Bersama (`middleware: auth, active` — `peneliti` & `pengelola`)
| Method | URI | Nama Route | Controller / Fitur |
| :--- | :--- | :--- | :--- |
| `GET` | `/dashboard` | `dashboard` | `DashboardController@index` — Kartu KPI (situs aktif/gagal, rata-rata IA/IP/IU, distribusi Tingkatan), pemilih snapshot, filter wilayah/jenis/Tingkatan, dan 3 grafik Chart.js (Peringkat IPP, 4 Wilayah, Seluler vs Komputer) + tabel alternatif WCAG. |
| `GET` | `/prioritas` | `prioritas.index` | `PriorityController@index` — Peringkat & Tingkatan Tertil terpisah 2 tab (Kelompok A: Portal Utama IPP Penuh vs Kelompok B: Perangkat Daerah IPP Teknis), filter, & daftar situs `gagal_dimuat`. |
| `GET` | `/simulasi` | `simulasi.index` | `SimulationController@index` — Simulasi sensitivitas bobot interaktif di browser (Alpine.js + `ipp.js`, 4 preset, 3 slider auto-balance 0..100 step 5, kolom `Δ` tanpa reload, tidak mengubah DB). |
| `GET` | `/situs/{website}` | `situs.show` | `WebsiteDetailController@show` — Profil situs, skor indeks, rincian `unique_issues` per halaman (WCAG, badge `axe`/`WAVE`/`Equal Access`, status verifikasi, jumlah `perlu_tinjau`), dan median metrik Lighthouse (FCP, LCP + indikator `≤ 2,5 dtk`, TBT, CLS). |
| `GET` | `/laporan` | `laporan.index` | `ReportController@index` — Pusat laporan & pratinjau data terolah per snapshot. |
| `GET` | `/laporan/ekspor/pdf` | `laporan.pdf` | `ReportController@exportPdf` — Unduh PDF laporan lengkap (ringkasan, 2 kelompok peringkat, gagal dimuat, rincian situs, simulasi 4 preset). |
| `GET` | `/laporan/ekspor/xlsx` | `laporan.xlsx` | `ReportController@exportXlsx` — Unduh buku kerja Excel `.xlsx` 4 lembar kerja. |
| `GET` | `/laporan/ekspor/csv` | `laporan.csv` | `ReportController@exportCsv` — Unduh ringkasan tabel skor CSV UTF-8 BOM. |
| `GET` | `/metodologi` | `metodologi.index` | `MethodologyController@index` — Dokumentasi Rumus 2.1–2.4, aturan presisi, 4 langkah normalisasi selector, dan klasifikasi Tertil. |
| `GET/PATCH/DELETE` | `/profile` | `profile.*` | `ProfileController` — Kelola profil & sandi pengguna sendiri (Bahasa Indonesia). |

### 2.3 Rute Khusus `peneliti` (`middleware: auth, active, role:peneliti` — HTTP `403` untuk `pengelola`)
| Modul | URI & Method | Nama Route | Controller & Fitur Utama |
| :--- | :--- | :--- | :--- |
| **Pengguna** | `GET/POST/PUT/PATCH/DELETE /pengguna*` | `pengguna.*` | `Admin\UserController` — CRUD akun `peneliti`/`pengelola`, toggle `is_active`, proteksi anti-nonaktif/hapus diri sendiri. |
| **Wilayah** | `GET/POST/PUT/DELETE /kelola/wilayah*` | `kelola.wilayah.*` | `Admin\RegionController` — CRUD 4 wilayah penyangga IKN. |
| **Instansi** | `GET/POST/PUT/DELETE /kelola/instansi*` | `kelola.instansi.*` | `Admin\InstitutionController` — CRUD instansi `pemda` & `perangkat_daerah` + filter. |
| **Situs** | `GET/POST/PUT/DELETE /kelola/situs*`, `PATCH /kelola/situs/{website}/status`, `POST /kelola/situs/{website}/token-survei` | `kelola.situs.*` | `Admin\WebsiteController` — CRUD situs, indikator kelengkapan `x/5 Halaman`, toggle `aktif`/`gagal_dimuat` + alasan wajib, generate `survey_token` 32 karakter khusus `disurvei = true`. |
| **Halaman** | `GET/POST/PUT/DELETE /kelola/halaman*` | `kelola.halaman.*` | `Admin\PageController` — Penambahan bertahap maks. 5 halaman (`1 beranda` + `4 layanan`), normalisasi `url_norm` otomatis. |
| **Impor CSV** | `GET /impor/{jenis}`, `GET /impor/{jenis}/templat`, `POST /impor/{jenis}/pratinjau`, `POST /impor/{jenis}/simpan`, `POST /impor/{jenis}/batal` | `impor.*` | `Admin\ImportController` (`jenis ∈ {audit, lighthouse, survei}`) — Unduh templat baku dari `resources/templates/`, pratinjau valid vs ditolak per baris, simpan transaksional + auto-deduplikasi audit + peringatan Lighthouse `< 3`. |
| **Verifikasi** | `GET /verifikasi`, `POST /verifikasi/sampel`, `PATCH /verifikasi/{verification}` | `verifikasi.*` | `Admin\VerificationController` — Sampling deterministik ±10% (`Mt19937` + `seed`), penandaan `benar_masalah`/`positif_palsu` + catatan, metrik Ketepatan & Cakupan WCAG A+AA. |
| **Statistik** | `GET /statistik`, `GET /statistik/ekspor-spss` | `statistik.*` | `Admin\StatisticsController` — Wilcoxon, Kruskal-Wallis, Kendall W, Spearman (+ peringatan `n` kecil), Korelasi Butir-Total, Alfa Cronbach, & ekspor CSV siap SPSS/JASP (`jenis=situs` & `jenis=survei`). |
| **Snapshot** | `GET /snapshot`, `POST /snapshot`, `DELETE /snapshot/{snapshot}` | `snapshot.*` | `Admin\SnapshotController` — Pra-cek kelengkapan `< 5` halaman, tombol "Hitung Ulang & Simpan Snapshot", riwayat snapshot. |

---

## 3. Struktur Basis Data (14 Tabel Domain)

Urutan migrasi disusun mengikuti grafik ketergantungan *Foreign Key* (catatan penting: `unique_issues` #7 dimigrasi sebelum `raw_findings` #8 karena `raw_findings.unique_issue_id` merujuk ke `unique_issues.id`):

| No | File Migrasi / Tabel | Model Eloquent | Kolom & Indeks Kunci |
| :-: | :--- | :--- | :--- |
| 1 | `0001_01_01_000000_create_users_table` (`users`) | `User` | `id`, `name`, `email` (unique), `password`, `role` (`peneliti`/`pengelola`), `is_active` (bool, default `true`), `timestamps`. *(Termasuk tabel infra `password_reset_tokens`, `sessions`; plus `cache` & `jobs` pada migrasi `000001`–`000002`).* |
| 2 | `2026_01_01_000002_create_regions_table` (`regions`) | `Region` | `id`, `kode` (unique: `PPU`, `KUKAR`, `BPN`, `SMD`), `nama`, `timestamps`. |
| 3 | `2026_01_01_000003_create_institutions_table` (`institutions`) | `Institution` | `id`, `region_id` (FK), `nama`, `jenis` (`pemda`/`perangkat_daerah`), `timestamps`. |
| 4 | `2026_01_01_000004_create_websites_table` (`websites`) | `Website` | `id`, `institution_id` (FK), `url`, `jenis` (`portal_utama`/`perangkat_daerah`), `disurvei` (bool), `survey_token` (string 32, unique, nullable), `status` (`aktif`/`gagal_dimuat`), `alasan_status` (nullable), `tanggal_cek` (date), `timestamps`. |
| 5 | `2026_01_01_000005_create_pages_table` (`pages`) | `Page` | `id`, `website_id` (FK), `url`, `url_norm` (indexed), `tipe` (`beranda`/`layanan`), `urutan` (1–5), `timestamps`. **Unique:** `(website_id, urutan)`. |
| 6 | `2026_01_01_000006_create_audit_imports_table` (`audit_imports`) | `AuditImport` | `id`, `alat` (`axe`/`wave`/`equal_access`/`gabungan`), `nama_berkas`, `jumlah_valid`, `jumlah_ditolak`, `user_id` (FK), `timestamps`. |
| 7 | `2026_01_01_000007_create_unique_issues_table` (`unique_issues`) | `UniqueIssue` | `id`, `page_id` (FK), `kriteria_wcag` (50), `selector_norm` (255), `terdeteksi_axe`, `terdeteksi_wave`, `terdeteksi_equal_access`, `timestamps`. **Unique:** `(page_id, kriteria_wcag, selector_norm)`. |
| 8 | `2026_01_01_000008_create_raw_findings_table` (`raw_findings`) | `RawFinding` | `id`, `audit_import_id` (FK), `page_id` (FK), `alat`, `rule_id`, `kriteria_wcag`, `level` (`A`/`AA`/`AAA`/`lainnya`), `dampak`, `selector`, `selector_norm` (255), `tipe` (`pelanggaran`/`perlu_tinjau`), `deskripsi`, `is_counted` (bool), `unique_issue_id` (FK nullable), `timestamps`. |
| 9 | `2026_01_01_000009_create_manual_verifications_table` (`manual_verifications`) | `ManualVerification` | `id`, `unique_issue_id` (FK), `alat_sampel`, `hasil` (`menunggu`/`benar_masalah`/`positif_palsu`), `catatan`, `user_id` (FK nullable), `seed` (bigint), `timestamps`. |
| 10 | `2026_01_01_000010_create_lighthouse_runs_table` (`lighthouse_runs`) | `LighthouseRun` | `id`, `page_id` (FK), `perangkat` (`seluler`/`komputer`), `percobaan` (1–3), `skor`, `fcp_s`, `lcp_s`, `tbt_ms`, `cls` (semua `double`), `versi`, `tanggal_uji`, `timestamps`. **Unique:** `(page_id, perangkat, percobaan)`. |
| 11 | `2026_01_01_000011_create_survey_responses_table` (`survey_responses`) | `SurveyResponse` | `id`, `website_id` (FK), `sumber` (`form`/`impor`), `perangkat`, `tugas1..3` (bool), `is_valid` (bool), `alasan_tidak_valid`, `created_at`. **Tanpa kolom PII/IP.** |
| 12 | `2026_01_01_000012_create_survey_answers_table` (`survey_answers`) | `SurveyAnswer` | `id`, `survey_response_id` (FK), `instrumen` (`nielsen`/`sus`), `nomor_butir` (1–18 / 1–10), `nilai` (1–5). **Unique:** `(survey_response_id, instrumen, nomor_butir)`. |
| 13 | `2026_01_01_000013_create_index_snapshots_table` (`index_snapshots`) | `IndexSnapshot` | `id`, `nama`, `w_a`, `w_p`, `w_u` (`double`), `catatan_peringatan` (json nullable), `dibuat_oleh` (FK users), `timestamps`. |
| 14 | `2026_01_01_000014_create_website_scores_table` (`website_scores`) | `WebsiteScore` | `id`, `snapshot_id` (FK), `website_id` (FK), `nilai_akses_mentah`, `ia`, `ip`, `iu` (nullable), `ipp` (semua `double`), `jenis_ipp` (`penuh`/`teknis`), `peringkat`, `tingkatan` (1–3), `timestamps`. **Unique:** `(snapshot_id, website_id)`. |

### Data Seeder Default (`DatabaseSeeder`)
- **`UserSeeder`:** `peneliti@deapu.id` (`peneliti`) dan `pengelola@deapu.id` (`pengelola`), kata sandi `password123`.
- **`RegionSeeder`:** `PPU`, `KUKAR`, `BPN`, `SMD`.
- **`DummyPortalSeeder`:** 4 portal utama (`disurvei = true` + `survey_token` 32 karakter) + 8 situs perangkat daerah aktif (`disurvei = false`) + 1 situs `gagal_dimuat` (`https://dishub.kukarkab.go.id`), masing-masing 5 halaman = **65 halaman**.

---

## 4. Hasil Pengujian Terakhir

Pengujian terakhir dijalankan pada akhir Fase 6 (15 Desember 2026) dengan status **100% PASS**:

- **`php artisan test` (SQLite `:memory:`):** **67 passed (817 assertions)** dalam 22,38 detik (0 gagal).
- **`npm test` (`node --test tests/js/ipp.test.mjs`):** **5 passed, 0 failed** dalam 330 ms.
- **`npm run build` (Vite 7.3.8):** **Berhasil** tanpa *warning*/*error* (`public/build/manifest.json`, CSS 43,36 kB, JS 342,40 kB).
- **Audit Statis & Dinamis WCAG 2.1 AA:** 0 temuan kontras rendah / teks Inggris / lompatan heading pada seluruh 59 berkas Blade dan 21 rute uji (`WcagAndLocalizationAuditTest`).

### Ringkasan Status 10 Skenario Black-Box + Tes Otorisasi (PRD Bagian 6)
| No | Skenario | Berkas Uji | Hasil |
| :-: | :--- | :--- | :-: |
| 1 | Deduplikasi 3 alat (`audit_dedup.csv` → 2 `unique_issues`) | `tests/Feature/AuditDeduplicationTest.php` | **PASS** |
| 2 | IA (`18, 42, 6` → `66,7; 0,0; 100,0` + `max == min` → `100,0`) | `tests/Unit/IndexCalculatorTest.php` | **PASS** |
| 3 | IP (seluler `60`, komputer `80` → `70,0`) | `tests/Unit/IndexCalculatorTest.php` | **PASS** |
| 4 | SUS Ekstrem (`100,0` dan `0,0`) | `tests/Unit/IndexCalculatorTest.php` | **PASS** |
| 5 | IU (SUS `62,5`, Nielsen `3,6` → `63,8`) | `tests/Unit/IndexCalculatorTest.php` | **PASS** |
| 6 | IPP Setara pecahan eksak `1/3` (`33,2`) — PHP & JS | `tests/Unit/IndexCalculatorTest.php`, `tests/js/ipp.test.mjs` | **PASS** |
| 7 | IPP Teknis (`31,7`) + pemisahan 2 kelompok & Tertil | `tests/Unit/IndexCalculatorTest.php`, `tests/Feature/SnapshotPriorityTest.php`, `tests/js/ipp.test.mjs` | **PASS** |
| 8 | Simulasi bobot `0,2 / 0,6 / 0,2` (`31,9`) + auto-balance slider | `tests/Unit/IndexCalculatorTest.php`, `tests/js/ipp.test.mjs` | **PASS** |
| 9 | Survei CSV tidak lengkap (`survey_incomplete.csv`) & anonimitas | `tests/Feature/SurveyImportValidationTest.php` | **PASS** |
| 10 | Situs `gagal_dimuat` dikecualikan + ekspor PDF/XLSX/CSV valid 200 | `tests/Feature/FailedWebsiteAndExportTest.php`, `tests/Feature/PhaseFourPagesAndSnapshotTest.php` | **PASS** |
| 11 | Otorisasi RBAC (`pengelola` → HTTP `403` ke rute khusus `peneliti`) | `tests/Feature/AuthorizationTest.php` | **PASS** |

---

## 5. Daftar Hal yang Masih Perlu Dikerjakan / Diverifikasi

Meskipun seluruh kebutuhan inti v1 pada `docs/PRD.md` telah selesai 100%, daftar berikut perlu diselesaikan secara bertahap untuk persiapan operasional, pengumpulan data penelitian, dan sidang skripsi:

### A. Penyesuaian Environment Lokal (Prioritas Tinggi Sebelum Demo/Sidang)
1. **Pasang PHP 8.3+ & Composer di Global `PATH`:** Saat ini di mesin pengembangan, PHP yang terdeteksi adalah `C:\xampp\php\php.exe` (PHP `8.2.12`) tanpa masuk `PATH` sistem, dan `composer` belum terpasang global (pengembangan memakai `composer.phar` sementara). Pasang PHP 8.3+ & Composer global (mis. via Laravel Herd atau Laragon) agar perintah `php artisan ...` dan `composer ...` dapat dijalankan langsung di terminal mana pun.
2. **Aktifkan Layanan MySQL/MariaDB & Beralih dari SQLite di `.env`:** Saat ini `.env` lokal menggunakan `DB_CONNECTION=sqlite` (`database/database.sqlite`) karena layanan MariaDB XAMPP sedang tidak berjalan. Untuk demo sidang berbasis MySQL/MariaDB, nyalakan MySQL, buat basis data `deapu`, salin blok `DB_*` dari `.env.example` ke `.env`, lalu jalankan `php artisan migrate:fresh --seed`.
3. **Aktifkan Ekstensi PHP Opsional & Optimasi Produksi:** Aktifkan `extension=gd` dan `extension=zip` di `php.ini` jika ingin dukungan gambar PNG di DomPDF dan `ZipArchive` native pada `SimpleXlsxBuilder`. Saat siap rilis/deploy, ubah `"optimize-autoloader": true` di `composer.json` lalu jalankan `composer dump-autoload --optimize`.

### B. Verifikasi Manual & Bukti Pengujian Bab IV Skripsi
4. **Audit Visual Browser, Responsivitas 360px, & Screen Reader:**
   - Buka aplikasi di browser (`php artisan serve`), jalankan *axe DevTools* dan *Lighthouse Accessibility* pada `/login`, `/dashboard`, `/prioritas`, `/simulasi`, dan `/survei/{token}` (lebar viewport `360px`) untuk tangkapan layar bukti NF-01.
   - Uji navigasi keyboard penuh (`Tab`, `Enter`, panah slider) dan pastikan tombol toggle *"Tampilkan Tabel Data Alternatif"* pada ketiga grafik Chart.js berfungsi mulus.
5. **Verifikasi File Ekspor di Aplikasi Desktop:** Unduh laporan PDF, Excel (`.xlsx`), dan CSV dari `/laporan`, lalu buka menggunakan PDF Reader dan Microsoft Excel / LibreOffice Calc untuk memastikan tata letak cetak A4 dan 4 lembar kerja Excel sudah rapi.
6. **Validasi Silang Statistik dengan SPSS / JASP:** Unduh kedua berkas CSV dari tombol *"Ekspor Dataset Siap SPSS/JASP (CSV)"* pada `/statistik`, lalu uji silang nilai Wilcoxon, Kruskal-Wallis, Kendall W, Spearman, korelasi butir-total, dan Alfa Cronbach pada JASP/SPSS sebagai bukti validitas komputasi di Bab IV.
7. **Input Data Lapangan Nyata:** Ganti data dummy seeder dengan daftar situs riil, unggah hasil audit asli (`axe`, `WAVE`, `Equal Access`), hasil 3 percobaan Lighthouse, dan kumpulkan tanggapan survei responden riil melalui `/survei/{token}` atau impor CSV, lalu buat snapshot resmi.

### C. Penguatan Keamanan & Fitur Opsional Pasca-v1
8. **Pertimbangkan Penonaktifan Registrasi Publik (`/register`):** Rute `/register` bawaan Breeze saat ini masih aktif (agar tes autentikasi bawaan Breeze tetap lulus) dengan peran default `pengelola`. Untuk lingkungan produksi/pengumpulan data agar akun hanya dibuat oleh `peneliti` lewat `/pengguna`, pertimbangkan menonaktifkan rute `/register` di `routes/auth.php` (dan sesuaikan `tests/Feature/Auth/RegistrationTest.php`).
9. **Fitur Opsional PRD Bagian 1.6 — Parser JSON Mentah Lighthouse:** PRD mengunci impor Lighthouse v1 berbasis templat CSV baku, sedangkan *parser* berkas JSON mentah keluaran Lighthouse CLI/DevTools bersifat opsional pasca seluruh fitur utama & 10 tes lulus — dapat ditambahkan ke `ImportService` bila dibutuhkan untuk mempercepat input data lapangan.
10. **Inisialisasi Repositori Git (Opsional):** Folder `d:\project-skripsi` saat ini belum terlihat memiliki commit/remote cadangan yang terkonfigurasi — disarankan melakukan `git init` + commit rutin & cadangan ke repositori privat GitHub/GitLab sebelum pengumpulan data lapangan.
