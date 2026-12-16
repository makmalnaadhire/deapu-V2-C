# DEAPU — Dasbor Evaluasi Aksesibilitas, Performa, dan Usability

Aplikasi web skripsi S1 Sistem Informasi untuk mengevaluasi dan memeringkatkan prioritas perbaikan portal layanan publik pada **4 Wilayah Kawasan Penyangga Ibu Kota Nusantara (IKN)**:
- **PPU** — Kabupaten Penajam Paser Utara
- **KUKAR** — Kabupaten Kutai Kartanegara
- **BPN** — Kota Balikpapan
- **SMD** — Kota Samarinda

Aplikasi ini menggabungkan tiga dimensi evaluasi terukur — **Indeks Aksesibilitas (IA)** berbasis WCAG 2.1 Level A/AA lintas 3 alat otomatis (`axe`, `WAVE`, `IBM Equal Access`), **Indeks Performa (IP)** berbasis median 3 percobaan Google Lighthouse (seluler & komputer), dan **Indeks Usability (IU)** berbasis kuesioner anonim Heuristik Nielsen (18 butir) + *System Usability Scale* / SUS (10 butir) — menjadi **Indeks Prioritas Perbaikan (IPP)** dan klasifikasi **Tingkatan Prioritas (Metode Tertil)** yang dipisahkan antara **Portal Utama (IPP Penuh 3 Dimensi)** dan **Perangkat Daerah (IPP Teknis 2 Dimensi)**.

---

## 1. Persyaratan Sistem

- **PHP:** 8.3+ *(direkomendasikan; minimum 8.2+ untuk Laravel 12)* dengan ekstensi aktif: `PDO`, `pdo_mysql`, `pdo_sqlite`, `mbstring`, `openssl`, `curl`, `dom`, `xml`, `fileinfo`, `bcmath`, `zlib`, `random`.
- **Composer:** Versi 2.x.
- **Node.js & npm:** Node.js 18+ / 20+ (untuk kompilasi Tailwind CSS, Alpine.js, Chart.js, Vite, dan pengujian unit JavaScript `ipp.js`).
- **Basis Data:** MySQL 8.0+ / MariaDB 10.4+ (melalui **Laragon**, **Laravel Herd**, atau **XAMPP**). Pengujian otomatis memakai **SQLite in-memory** sesuai konfigurasi `phpunit.xml`.

---

## 2. Langkah Instalasi Lokal (Laragon / Laravel Herd / XAMPP)

1. **Masuk ke direktori proyek dan pasang dependensi PHP & JavaScript:**
   ```bash
   composer install
   npm install
   ```

2. **Salin berkas konfigurasi lingkungan dan bangkitkan kunci aplikasi:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. **Konfigurasi basis data MySQL/MariaDB pada `.env`:**
   Buat basis data kosong bernama `deapu` di Laragon/Herd/XAMPP (phpMyAdmin/HeidiSQL/DBngin), lalu pastikan konfigurasi `.env` sesuai:
   ```dotenv
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=deapu
   DB_USERNAME=root
   DB_PASSWORD=
   ```
   *(Opsional: untuk percobaan cepat tanpa MySQL, ubah `DB_CONNECTION=sqlite` dan siapkan berkas kosong `database/database.sqlite`.)*

4. **Jalankan seluruh 14 migrasi domain beserta seeder data awal:**
   ```bash
   php artisan migrate:fresh --seed
   ```

5. **Kompilasi aset frontend (Tailwind CSS, Alpine.js, Chart.js, `ipp.js`):**
   ```bash
   npm run build
   ```

6. **Jalankan server lokal:**
   - **Laravel Herd:** Akses langsung melalui domain `.test` sesuai folder Herd.
   - **Laragon / CLI:**
     ```bash
     php artisan serve
     ```
     Lalu buka `http://127.0.0.1:8000` di peramban.

---

## 3. Akun Demo Default & Tautan Survei Publik

Setelah menjalankan `php artisan migrate:fresh --seed`, akun berikut otomatis tersedia:

| Peran | Email | Kata Sandi | Hak Akses |
| :--- | :--- | :--- | :--- |
| **Peneliti** | `peneliti@deapu.id` | `password123` | Akses penuh: Kelola Data Master (`/kelola/*`), Impor CSV (`/impor/*`), Verifikasi Manual (`/verifikasi`), Analisis Statistik (`/statistik`), Snapshot (`/snapshot`), Kelola Pengguna (`/pengguna`), serta seluruh halaman dasbor & laporan. |
| **Pengelola** | `pengelola@deapu.id` | `password123` | Akses baca & simulasi: Dasbor (`/dashboard`), Peringkat (`/prioritas`), Simulasi Bobot (`/simulasi`), Rincian Situs (`/situs/{website}`), Laporan PDF/XLSX/CSV (`/laporan`), dan Metodologi (`/metodologi`). Akses ke rute khusus `peneliti` dikembalikan HTTP **403 Forbidden**. |

Data awal seeder juga memuat **4 wilayah tetap** (`PPU`, `KUKAR`, `BPN`, `SMD`), **4 portal utama** (`disurvei = true`), **8 situs perangkat daerah aktif** (`disurvei = false`), **1 situs `gagal_dimuat`** (`https://dishub.kukarkab.go.id`), lengkap dengan **65 halaman** (5 halaman per situs). Contoh tautan formulir survei publik anonim (tanpa login):
- `/survei/ppuportalutama2026deapusurvey001`

---

## 4. Menjalankan 10 Skenario Uji Otomatis (Lampiran Bab IV)

Seluruh pengujian berjalan terisolasi menggunakan **SQLite in-memory** (tidak mengubah basis data MySQL lokal) dan fixture deterministik pada folder `tests/fixtures/`.

### Jalankan Seluruh Test Suite
```bash
# 1. Seluruh Unit & Feature Test PHP (Laravel / PHPUnit)
php artisan test

# 2. Pengujian Unit JavaScript (resources/js/ipp.js — Skenario 6, 7, 8 & auto-balance slider)
npm test
```

### Pemetaan 10 Skenario Black-Box + Otorisasi untuk Bukti Pengujian Bab IV

| No | Skenario Black-Box (`docs/PRD.md` Bag. 6) | File Uji | Perintah Filter Spesifik |
| :-: | :--- | :--- | :--- |
| 1 | Deduplikasi lintas 3 alat (`audit_dedup.csv` → tepat 2 `unique_issues`) | `tests/Feature/AuditDeduplicationTest.php` | `php artisan test --filter=AuditDeduplicationTest` |
| 2 | Indeks Aksesibilitas IA (`18, 42, 6` → `66,7; 0,0; 100,0` + `max == min` → `100,0`) | `tests/Unit/IndexCalculatorTest.php` | `php artisan test --filter=test_skenario_2` |
| 3 | Indeks Performa IP (seluler `60`, komputer `80` → `70,0`) | `tests/Unit/IndexCalculatorTest.php` | `php artisan test --filter=test_skenario_3` |
| 4 | SUS Ekstrem (`100,0` dan `0,0`) | `tests/Unit/IndexCalculatorTest.php` | `php artisan test --filter=test_skenario_4` |
| 5 | Indeks Usability IU (SUS `62,5`, Nielsen `3,6` → `63,8`) | `tests/Unit/IndexCalculatorTest.php` | `php artisan test --filter=test_skenario_5` |
| 6 | IPP Setara pecahan eksak `1/3` (`33,2`) | `tests/Unit/IndexCalculatorTest.php` & `tests/js/ipp.test.mjs` | `php artisan test --filter=test_skenario_6` & `npm test` |
| 7 | IPP Teknis `disurvei = false` (`31,7`) + pemisahan 2 kelompok | `tests/Unit/IndexCalculatorTest.php` & `tests/Feature/SnapshotPriorityTest.php` | `php artisan test --filter=SnapshotPriorityTest` |
| 8 | Simulasi Bobot `0,2 / 0,6 / 0,2` (`31,9`) PHP + JS | `tests/Unit/IndexCalculatorTest.php` & `tests/js/ipp.test.mjs` | `php artisan test --filter=test_skenario_8` & `npm test` |
| 9 | Validasi Survei CSV Tidak Lengkap (`survey_incomplete.csv`) & anonimitas | `tests/Feature/SurveyImportValidationTest.php` | `php artisan test --filter=SurveyImportValidationTest` |
| 10 | Situs `gagal_dimuat` dikecualikan + Ekspor PDF/XLSX/CSV valid 200 OK | `tests/Feature/FailedWebsiteAndExportTest.php` | `php artisan test --filter=FailedWebsiteAndExportTest` |
| 11 | Otorisasi RBAC (`pengelola` → HTTP `403` pada `/impor/audit`, `/kelola/situs`, dll.) | `tests/Feature/AuthorizationTest.php` | `php artisan test --filter=AuthorizationTest` |

Pengujian tambahan yang turut terverifikasi:
- **Statistik & Sampling Deterministik:** `php artisan test --filter=StatisticsServiceTest`
- **Audit Kepatuhan WCAG 2.1 AA & Bahasa Indonesia:** `php artisan test --filter=WcagAndLocalizationAuditTest`

---

## 5. Struktur Folder Service Layer & Modul Inti

```text
app/
├── Http/
│   ├── Controllers/
│   │   ├── Admin/                 # Controller khusus peran Peneliti (wilayah, instansi, situs, halaman, impor, verifikasi, statistik, snapshot, pengguna)
│   │   ├── DashboardController.php
│   │   ├── PriorityController.php
│   │   ├── SimulationController.php
│   │   ├── WebsiteDetailController.php
│   │   ├── ReportController.php
│   │   ├── MethodologyController.php
│   │   └── PublicSurveyController.php
│   └── Middleware/
│       ├── EnsureUserHasRole.php  # Otorisasi ketat RBAC (HTTP 403 Forbidden)
│       └── EnsureUserIsActive.php # Penolakan akun berstatus nonaktif
├── Models/                        # 14 Model Eloquent (users, regions, institutions, websites, pages, audit_imports, unique_issues, raw_findings, manual_verifications, lighthouse_runs, survey_responses, survey_answers, index_snapshots, website_scores)
├── Services/                      # 9 Service Layer Wajib
│   ├── UrlNormalizer.php          # Normalisasi URL halaman (lowercase host, hapus trailing slash & query/fragment opsional)
│   ├── SelectorNormalizer.php     # 4 langkah deterministik normalisasi CSS selector (<= 255 karakter)
│   ├── ImportService.php          # Parsing & validasi per baris CSV (Audit, Lighthouse, Survei) + pratinjau sebelum simpan
│   ├── DeduplicationService.php   # Pembentukan union set unique_issues lintas axe, WAVE, dan Equal Access
│   ├── IndexCalculator.php        # Pure functions tanpa query DB (IA, IP, SUS, IU, IPP, IPP Teknis, presisi double)
│   ├── PriorityService.php        # Pemisahan 2 kelompok peringkat, metode Tertil terisolasi, & pembuatan snapshot
│   ├── VerificationService.php    # Sampling acak ±10% deterministik (Mt19937 berbasis seed), Ketepatan, & Cakupan WCAG A+AA
│   ├── StatisticsService.php      # Wilcoxon, Kruskal-Wallis, Kendall W, Spearman, korelasi butir-total, Alfa Cronbach (MathPHP)
│   └── ReportService.php          # Generator Laporan PDF (DomPDF), Excel (.xlsx), Ringkasan CSV, & Dataset Siap-SPSS/JASP
└── Support/
    ├── NumberFormatter.php        # Pembulatan HALF_UP 1 desimal & koma Indonesia hanya pada lapisan tampilan/ekspor
    └── SimpleXlsxBuilder.php      # Pembangun OpenXML .xlsx multi-lembar kerja standar
resources/
├── js/ipp.js                      # Rumus IPP, 4 preset, & auto-balance 3 slider integer 0..100 step 5 di klien
├── templates/                     # Templat CSV baku (audit_template.csv, lighthouse_template.csv, survey_template.csv)
└── views/                         # Seluruh antarmuka Blade 100% Bahasa Indonesia sesuai WCAG 2.1 AA
tests/
├── fixtures/                      # CSV uji deterministik (audit_dedup.csv, survey_incomplete.csv, lighthouse_sample.csv)
├── Unit/                          # Pengujian rumus murni, normalizer, Tertil, statistik, & sampling
├── Feature/                       # Pengujian end-to-end impor, snapshot, ekspor, survei publik, RBAC, & audit WCAG
└── js/ipp.test.mjs                # Pengujian unit Node test runner untuk resources/js/ipp.js
```
