# PLAN.md — Rencana Arsitektur & Eksekusi DEAPU

Dokumen ini memetakan arsitektur aplikasi **DEAPU (Dasbor Evaluasi Aksesibilitas, Performa, dan Usability)** berdasarkan sumber kebenaran tunggal [`docs/PRD.md`](docs/PRD.md) dan aturan kerja [`AGENTS.md`](AGENTS.md).

---

## 1. Status Environment Lokal Terdeteksi

Hasil pemeriksaan environment pada workspace `d:\project-skripsi`:

| Komponen | Status | Detail Terdeteksi | Kesesuaian dengan PRD |
| :--- | :--- | :--- | :--- |
| **PHP** | Terdeteksi di XAMPP (belum di `PATH`) | `C:\xampp\php\php.exe` — **PHP 8.2.12 (cli)** (ZTS x64). Ekstensi aktif: `PDO`, `pdo_mysql`, `pdo_sqlite`, `mbstring`, `openssl`, `curl`, `dom`, `xml`, `fileinfo`, `bcmath`, `random`, `Phar`. | **Perlu perhatian:** PRD Bagian 2 mencantumkan PHP 8.3+. Ekstensi `gd` dan `zip` belum aktif di `php.ini` (dibutuhkan untuk ekspor XLSX/PDF). |
| **Composer** | **Belum terdeteksi** | Tidak ditemukan di `PATH`, `C:\ProgramData\ComposerSetup\bin`, maupun direktori XAMPP/Laragon/Herd. | **Wajib dipasang** sebelum eksekusi Fase 1 (`composer create-project` / `composer install`). |
| **Node.js & npm** | Terdeteksi di `PATH` | **Node.js `v26.14.0`**, **npm `12.2.3`** (`C:\Program Files\nodejs\`). | **Siap digunakan** (Tailwind CSS, Vite, Alpine.js, Chart.js, serta unit test `ipp.js`). |
| **Database Lokal** | Terdeteksi di XAMPP (belum di `PATH`) | `C:\xampp\mysql\bin\mysql.exe` — **MariaDB 10.4.32**. `pdo_sqlite` tersedia untuk pengujian otomatis in-memory. | **Siap digunakan** (MySQL/MariaDB lokal + SQLite in-memory di `phpunit.xml`). |
| **Workspace** | Bersih (pra-inisialisasi) | Hanya berisi `AGENTS.md` dan `docs/PRD.md`. | Siap untuk inisialisasi proyek Laravel pada Fase 1. |

> **Prasyarat Sebelum Fase 1:**
> 1. Instal **Composer** secara global (atau siapkan `composer.phar`).
> 2. Putuskan salah satu untuk PHP:
>    - **(Direkomendasikan sesuai PRD)** Pasang **PHP 8.3+** (mis. melalui Laravel Herd, Laragon, atau binary PHP 8.3+) dan tambahkan ke `PATH` beserta ekstensi `pdo_mysql`, `pdo_sqlite`, `gd`, `zip`, `mbstring`, `fileinfo`.
>    - **(Alternatif cepat)** Gunakan **PHP 8.2.12** dari XAMPP dengan Laravel 11/12, tambahkan `C:\xampp\php` ke `PATH`, dan aktifkan `extension=gd` serta `extension=zip` di `C:\xampp\php\php.ini`. (Catatan: `\Random\Engine\Mt19937` sudah didukung sejak PHP 8.2).

---

## 2. Arsitektur Folder Laravel (MVC + Service Layer)

Aplikasi menggunakan **Laravel stabil terbaru (minimal Laravel 11)**, Blade + Tailwind CSS + Alpine.js + Chart.js, autentikasi Laravel Breeze (Blade stack) yang dimodifikasi dengan RBAC (`peneliti`, `pengelola`), serta 100% teks antarmuka Bahasa Indonesia sesuai WCAG 2.1 AA.

```text
d:\project-skripsi\
├── app/
│   ├── Exports/
│   │   ├── PrioritySummaryExport.php      # Ekspor XLSX/CSV peringkat (2 kelompok + gagal_dimuat)
│   │   └── SpssDatasetExport.php          # Ekspor dataset mentah siap-SPSS/JASP
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Auth/                      # Controller Laravel Breeze (teks Bahasa Indonesia + cek is_active)
│   │   │   ├── DashboardController.php    # GET /dashboard
│   │   │   ├── PriorityController.php     # GET /prioritas (Tab Portal Utama & Perangkat Daerah)
│   │   │   ├── SimulationController.php   # GET /simulasi (Simulasi Bobot IPP interaktif)
│   │   │   ├── WebsiteDetailController.php# GET /situs/{website}
│   │   │   ├── ReportController.php       # GET /laporan + endpoint unduh PDF, XLSX/CSV, SPSS/JASP
│   │   │   ├── MethodologyController.php  # GET /metodologi
│   │   │   ├── PublicSurveyController.php # GET/POST /survei/{token} (publik, tanpa PII/IP)
│   │   │   └── Admin/                     # Dilindungi middleware auth, active, role:peneliti
│   │   │       ├── RegionController.php       # /kelola/wilayah
│   │   │       ├── InstitutionController.php  # /kelola/instansi
│   │   │       ├── WebsiteController.php      # /kelola/situs
│   │   │       ├── PageController.php         # /kelola/halaman (maks. 5 halaman: 1 beranda + 4 layanan)
│   │   │       ├── ImportController.php       # /impor/{jenis} (audit, lighthouse, survei) + pratinjau + templat
│   │   │       ├── VerificationController.php # /verifikasi (sampling ±10% & input hasil manual)
│   │   │       ├── StatisticsController.php   # /statistik (Wilcoxon, Kruskal-Wallis, Kendall W, Spearman, Cronbach)
│   │   │       ├── SnapshotController.php     # /snapshot (buat snapshot, peringatan <5 halaman, max==min)
│   │   │       └── UserController.php         # /pengguna (manajemen akun peneliti/pengelola)
│   │   ├── Middleware/
│   │   │   ├── EnsureUserHasRole.php      # Alias 'role' → HTTP 403 Forbidden jika peran tidak sesuai
│   │   │   └── EnsureUserIsActive.php     # Alias 'active' → tolak akun nonaktif (is_active = false)
│   │   └── Requests/                      # FormRequest validasi dengan pesan Bahasa Indonesia
│   ├── Models/                            # 14 Model Eloquent (1:1 dengan 14 tabel PRD)
│   │   ├── User.php
│   │   ├── Region.php
│   │   ├── Institution.php
│   │   ├── Website.php
│   │   ├── Page.php
│   │   ├── AuditImport.php
│   │   ├── UniqueIssue.php
│   │   ├── RawFinding.php
│   │   ├── ManualVerification.php
│   │   ├── LighthouseRun.php
│   │   ├── SurveyResponse.php
│   │   ├── SurveyAnswer.php
│   │   ├── IndexSnapshot.php
│   │   └── WebsiteScore.php
│   ├── Services/                          # 9 Service class wajib (detail pada Bagian 4)
│   │   ├── UrlNormalizer.php
│   │   ├── SelectorNormalizer.php
│   │   ├── ImportService.php
│   │   ├── DeduplicationService.php
│   │   ├── IndexCalculator.php
│   │   ├── PriorityService.php
│   │   ├── VerificationService.php
│   │   ├── StatisticsService.php
│   │   └── ReportService.php
│   └── Support/
│       └── NumberFormatter.php            # Pembulatan HALF_UP 1 desimal & koma Indonesia (hanya tampilan/ekspor)
├── bootstrap/
│   └── app.php                            # Registrasi middleware alias 'role' & 'active'
├── database/
│   ├── factories/                         # Factory untuk model uji
│   ├── migrations/                        # 14 migrasi domain terurut (detail pada Bagian 3)
│   └── seeders/
│       ├── DatabaseSeeder.php
│       ├── RegionSeeder.php               # Seed 4 wilayah penyangga IKN: PPU, KUKAR, BPN, SMD
│       └── UserSeeder.php                 # Akun awal peneliti & pengelola
├── resources/
│   ├── css/
│   │   └── app.css                        # Tailwind CSS + gaya fokus WCAG 2.1 AA (kontras ≥ 4,5:1)
│   ├── js/
│   │   ├── app.js                         # Alpine.js, Chart.js, utilitas toggle tabel aksesibel
│   │   └── ipp.js                         # Algoritma slider simulasi bobot + kalkulasi IPP/peringkat/delta
│   ├── templates/                         # Templat CSV baku siap unduh
│   │   ├── audit_template.csv
│   │   ├── lighthouse_template.csv
│   │   └── survey_template.csv
│   └── views/
│       ├── layouts/                       # app.blade.php (skip-to-content), guest.blade.php, public.blade.php
│       ├── components/                    # accessible-chart.blade.php (canvas + tabel HTML), form-field, badge
│       ├── dashboard/
│       ├── prioritas/
│       ├── simulasi/
│       ├── situs/
│       ├── laporan/
│       ├── metodologi/
│       ├── survei/
│       ├── kelola/                        # wilayah, instansi, situs, halaman
│       ├── impor/
│       ├── verifikasi/
│       ├── statistik/
│       ├── snapshot/
│       ├── pengguna/
│       └── pdf/                           # Templat laporan DomPDF
├── routes/
│   ├── web.php                            # Rute publik, rute login, grup middleware role:peneliti
│   └── auth.php                           # Rute autentikasi Breeze
└── tests/
    ├── fixtures/                          # CSV fixture deterministik untuk 10 skenario black-box
    ├── Unit/                              # Pengujian rumus murni, normalizer, tertil, sampling, statistik
    ├── Feature/                           # Pengujian alur penuh, DB, impor, ekspor, survei, otorisasi 403
    └── js/                                # Pengujian unit JavaScript untuk resources/js/ipp.js
```

---

## 3. Urutan Migrasi 14 Tabel Basis Data (`snake_case`)

Urutan migrasi disusun berdasarkan grafik ketergantungan *Foreign Key* (FK) agar berjalan bersih di MySQL/MariaDB maupun SQLite in-memory tanpa memerlukan migrasi perbaikan terpisah.

> **Catatan Krusial Urutan FK:** Pada PRD Bagian 3, `raw_findings` memiliki FK nullable `unique_issue_id` yang merujuk ke `unique_issues.id`, sedangkan `unique_issues` hanya merujuk ke `pages.id`. Oleh karena itu, migrasi **`unique_issues` (urutan #7) wajib dieksekusi sebelum `raw_findings` (urutan #8)**.

| No | Nama Tabel | Ketergantungan FK | Kolom & Indeks Kunci (Sesuai PRD Bagian 3) |
| :-: | :--- | :--- | :--- |
| 1 | `users` | — | `id`, `name`, `email` (unique), `password`, `role` (`enum: peneliti, pengelola`), `is_active` (bool, default `true`), `remember_token`, `timestamps`. |
| 2 | `regions` | — | `id`, `kode` (string, unique: `PPU`, `KUKAR`, `BPN`, `SMD`), `nama`, `timestamps`. |
| 3 | `institutions` | `region_id` → `regions.id` | `id`, `region_id`, `nama`, `jenis` (`enum: pemda, perangkat_daerah`), `timestamps`. |
| 4 | `websites` | `institution_id` → `institutions.id` | `id`, `institution_id`, `url`, `jenis` (`enum: portal_utama, perangkat_daerah`), `disurvei` (bool, default `false`), `survey_token` (string 32, unique, nullable), `status` (`enum: aktif, gagal_dimuat`, default `aktif`), `alasan_status` (text, nullable), `tanggal_cek` (date, nullable), `timestamps`. |
| 5 | `pages` | `website_id` → `websites.id` | `id`, `website_id`, `url`, `url_norm` (string, indexed), `tipe` (`enum: beranda, layanan`), `urutan` (unsignedTinyInteger 1–5), `timestamps`. **Unique:** `(website_id, urutan)`. |
| 6 | `audit_imports` | `user_id` → `users.id` | `id`, `alat` (`enum: axe, wave, equal_access, gabungan`), `nama_berkas`, `jumlah_valid` (int), `jumlah_ditolak` (int), `user_id`, `timestamps`. |
| 7 | `unique_issues` | `page_id` → `pages.id` | `id`, `page_id`, `kriteria_wcag` (string 50), `selector_norm` (string 255), `terdeteksi_axe` (bool, default `false`), `terdeteksi_wave` (bool, default `false`), `terdeteksi_equal_access` (bool, default `false`), `timestamps`. **Unique index:** `(page_id, kriteria_wcag, selector_norm)`. |
| 8 | `raw_findings` | `audit_import_id` → `audit_imports.id`, `page_id` → `pages.id`, `unique_issue_id` → `unique_issues.id` (nullable) | `id`, `audit_import_id`, `page_id`, `alat` (`axe`/`wave`/`equal_access`), `rule_id`, `kriteria_wcag` (nullable), `level` (`A`/`AA`/`AAA`/`lainnya`), `dampak` (nullable), `selector` (text), `selector_norm` (string 255), `tipe` (`pelanggaran`/`perlu_tinjau`), `deskripsi` (text, nullable), `is_counted` (bool), `unique_issue_id` (FK nullable), `timestamps`. |
| 9 | `manual_verifications` | `unique_issue_id` → `unique_issues.id`, `user_id` → `users.id` (nullable) | `id`, `unique_issue_id`, `alat_sampel` (`axe`/`wave`/`equal_access`), `hasil` (`menunggu`/`benar_masalah`/`positif_palsu`, default `menunggu`), `catatan` (text, nullable), `user_id` (nullable), `seed` (bigInteger), `timestamps`. |
| 10 | `lighthouse_runs` | `page_id` → `pages.id` | `id`, `page_id`, `perangkat` (`seluler`/`komputer`), `percobaan` (unsignedTinyInteger 1–3), `skor` (double), `fcp_s` (double), `lcp_s` (double), `tbt_ms` (double), `cls` (double), `versi` (string), `tanggal_uji` (date), `timestamps`. **Unique index:** `(page_id, perangkat, percobaan)`. |
| 11 | `survey_responses` | `website_id` → `websites.id` | `id`, `website_id`, `sumber` (`form`/`impor`), `perangkat` (`seluler`/`komputer`), `tugas1` (bool), `tugas2` (bool), `tugas3` (bool), `is_valid` (bool, default `true`), `alasan_tidak_valid` (string, nullable), `created_at` (timestamp). **DILARANG** menambah kolom nama, email, alamat IP, atau identitas pribadi apa pun. |
| 12 | `survey_answers` | `survey_response_id` → `survey_responses.id` | `id`, `survey_response_id`, `instrumen` (`nielsen`/`sus`), `nomor_butir` (unsignedTinyInteger: 1–18 nielsen, 1–10 sus), `nilai` (unsignedTinyInteger 1–5). **Unique index:** `(survey_response_id, instrumen, nomor_butir)`. |
| 13 | `index_snapshots` | `dibuat_oleh` → `users.id` | `id`, `nama`, `w_a` (double), `w_p` (double), `w_u` (double), `catatan_peringatan` (json, nullable), `dibuat_oleh`, `timestamps`. |
| 14 | `website_scores` | `snapshot_id` → `index_snapshots.id`, `website_id` → `websites.id` | `id`, `snapshot_id`, `website_id`, `nilai_akses_mentah` (double), `ia` (double), `ip` (double), `iu` (double, nullable), `ipp` (double), `jenis_ipp` (`penuh`/`teknis`), `peringkat` (int), `tingkatan` (unsignedTinyInteger 1–3), `timestamps`. **Unique index:** `(snapshot_id, website_id)`. |

*(Selain 14 tabel domain di atas, migrasi standar infrastruktur Laravel seperti `sessions`, `password_reset_tokens`, `cache`, dan `jobs` tetap dipertahankan untuk mekanisme autentikasi/framework).*

---

## 4. Daftar Service Class Wajib (`app/Services/`)

Seluruh logika bisnis dan komputasi dipisahkan dari Controller ke 9 Service class berikut:

| No | Service Class | Tanggung Jawab Utama & Kontrak Metode |
| :-: | :--- | :--- |
| 1 | `UrlNormalizer` | Menormalisasi URL halaman (`lowercase` scheme & host, hapus query/fragment opsional, hapus trailing slash) agar pencocokan impor ke `pages.url_norm` konsisten. Metode utama: `normalize(string $url, bool $stripQueryAndFragment = true): string`. |
| 2 | `SelectorNormalizer` | Menjalankan 4 langkah normalisasi CSS selector deterministik (PRD 4.2): (1) `trim` + `lowercase`, (2) rapikan spasi & spasi sekitar `>`, `+`, `~`, (3) hapus `:nth-child(...)`, `:nth-of-type(...)`, `:first-child`, `:last-child`, (4) jaga panjang ≤ 255 karakter (hash deterministik bila melebihi batas indeks unik). Metode utama: `normalize(string $selector): string`. |
| 3 | `ImportService` | Parsing dan validasi **per baris** untuk 3 templat CSV baku (`audit_template.csv`, `lighthouse_template.csv`, `survey_template.csv`). Menghasilkan objek/array pratinjau sebelum simpan (`previewAudit`, `previewLighthouse`, `previewSurvey`) dan metode simpan transaksional (`commitAudit`, `commitLighthouse`, `commitSurvey`). Menegakkan: baris error ditolak tanpa membatalkan baris valid; `is_counted = true` hanya jika `level ∈ {A, AA}`, `tipe == pelanggaran`, dan `kriteria_wcag` terisi; peringatan jika percobaan Lighthouse `< 3`; pencatatan `is_valid = false` untuk baris survei tidak lengkap/di luar `1..5`. |
| 4 | `DeduplicationService` | Membentuk/memperbarui `unique_issues` (union set lintas `axe`, `wave`, `equal_access`) khusus dari `raw_findings` dengan `is_counted = true`, dikelompokkan berdasarkan `(page_id, kriteria_wcag, selector_norm)`. Memperbarui flag `terdeteksi_axe`, `terdeteksi_wave`, `terdeteksi_equal_access` dan menautkan `raw_findings.unique_issue_id`. Metode utama: `deduplicateForPages(array $pageIds)` & `deduplicateImport(AuditImport $import)`. |
| 5 | `IndexCalculator` | **Pure functions tanpa query DB**, menyimpan hasil dalam `double` presisi penuh tanpa pembulatan internal (PRD 4.3). Metode: `calculateIA(float $x, float $min, float $max)`, `calculateMedian(array $values)`, `calculateIP(array $mobileMedians, array $desktopMedians)`, `calculateSUS(array $susValues)`, `calculateIU(float $susMean, float $nielsenMean)`, `calculateIPP(float $ia, float $ip, float $iu, float $wA = 1/3, float $wP = 1/3, float $wU = 1/3)`, `calculateIPPTeknis(float $ia, float $ip)`. Menangani *edge case* `max == min` → `100.0`. |
| 6 | `PriorityService` | Mengorkestrasi penghitungan skor snapshot (memanggil `IndexCalculator`), mengecualikan situs `gagal_dimuat` dari `min`/`max` dan peringkat, mencatat peringatan bila ada situs aktif `< 5` halaman atau `max == min`, memisahkan peringkat ke 2 kelompok (**Portal Utama** `disurvei = true` → `penuh`; **Perangkat Daerah** `disurvei = false` → `teknis`), mengurutkan menurun berdasarkan IPP, menetapkan `peringkat`, serta mengklasifikasikan **Tingkatan Prioritas (Tertil)** secara terisolasi (`ceil(n/3)` teratas = 1, tengah = 2, sisanya = 3). |
| 7 | `VerificationService` | Melakukan sampling acak ±10% deterministik berbasis *seed* menggunakan `\Random\Engine\Mt19937` per alat (`axe`, `wave`, `equal_access`) untuk mengisi antrean `manual_verifications`, memproses pembaruan hasil (`benar_masalah`/`positif_palsu` + catatan), dan menghitung ringkasan tingkat positif palsu. |
| 8 | `StatisticsService` | Menghitung uji statistik & reliabilitas menggunakan PHP murni + `markrogoyski/math-php` untuk distribusi p-value: **Wilcoxon Signed-Rank**, **Kruskal-Wallis**, **Kendall's W**, **Korelasi Spearman**, **Korelasi Butir-Total**, dan **Alfa Cronbach**. |
| 9 | `ReportService` | Menghasilkan laporan **PDF** (`barryvdh/laravel-dompdf`), **XLSX/CSV** ringkasan peringkat (memisahkan 2 kelompok + mencantumkan situs `gagal_dimuat`), dan **dataset mentah siap-SPSS/JASP**. Seluruh angka tampilan/ekspor dibulatkan 1 desimal (`PHP_ROUND_HALF_UP`, format koma Indonesia) melalui `NumberFormatter`. |

---

## 5. Pemetaan 10 Skenario Uji Black-Box + Tes Otorisasi ke File Test Spesifik

Seluruh pengujian otomatis dijalankan menggunakan SQLite in-memory (`phpunit.xml`) untuk PHPUnit/Pest serta Node test runner untuk modul JavaScript `resources/js/ipp.js`.

### 5.1 Fixture Pengujian (`tests/fixtures/`)
- `tests/fixtures/audit_dedup.csv` — Data audit lintas 3 alat (`axe`, `wave`, `equal_access`) dengan pelanggaran identik (A/AA), pelanggaran unik lain, serta baris `perlu_tinjau` & `AAA`.
- `tests/fixtures/lighthouse_sample.csv` — Data Lighthouse seluler & komputer (3 percobaan serta kasus `< 3` percobaan).
- `tests/fixtures/survey_incomplete.csv` — Data survei berisi baris valid lengkap (28 butir) + baris dengan butir kosong dan nilai di luar `1..5`.

### 5.2 Pemetaan 11 Kriteria Lulus Wajib (PRD Bagian 6)

| No | Skenario PRD Bagian 6 | Jenis Tes | File Test Spesifik | Verifikasi Kunci |
| :-: | :--- | :--- | :--- | :--- |
| 1 | **Deduplikasi** | Feature | `tests/Feature/AuditDeduplicationTest.php` | 2 alat lapor pelanggaran A/AA identik pada halaman + elemen ternormalisasi sama + 1 alat lapor pelanggaran lain (via `audit_dedup.csv`) → tepat **2** `unique_issues` tersimpan; `perlu_tinjau`/AAA tidak dihitung (`is_counted = false`). |
| 2 | **Indeks Aksesibilitas (IA)** | Unit | `tests/Unit/IndexCalculatorTest.php` | Rata-rata masalah `18, 42, 6` → IA terformat `66,7`; `0,0`; `100,0` (HALF_UP). Uji *edge case* `max == min` → `100,0` + penanda peringatan. |
| 3 | **Indeks Performa (IP)** | Unit | `tests/Unit/IndexCalculatorTest.php` | Median seluler `60`, median komputer `80` → IP = `70,0` (plus uji median 3 percobaan & `< 3` percobaan). |
| 4 | **SUS Ekstrem** | Unit | `tests/Unit/IndexCalculatorTest.php` | Butir ganjil `5` & genap `1` → `100,0`; butir ganjil `1` & genap `5` → `0,0`. |
| 5 | **Indeks Usability (IU)** | Unit | `tests/Unit/IndexCalculatorTest.php` | `SUS_bar = 62,5`, `N_bar = 3,6` → `IU = 63.75` → terformat `63,8` (HALF_UP). |
| 6 | **IPP Setara** | Unit | `tests/Unit/IndexCalculatorTest.php` | `IA = 66.6666667`, `IP = 70.0`, `IU = 63.75`, bobot pecahan eksak `1/3, 1/3, 1/3` → terformat `33,2`. |
| 7 | **IPP Teknis** | Unit + Feature | `tests/Unit/IndexCalculatorTest.php` & `tests/Feature/SnapshotPriorityTest.php` | `IA = 66.6666667`, `IP = 70.0`, `disurvei = false` → IPP Teknis = `31,7`; Feature test memverifikasi pemisahan 2 kelompok peringkat & Tertil. |
| 8 | **Simulasi Bobot** | Unit PHP + Unit JS | `tests/Unit/IndexCalculatorTest.php` & `tests/js/ipp.test.mjs` | Data skenario 6 dengan bobot `0,2 / 0,6 / 0,2` → IPP = `31,9`. Tes JS juga memverifikasi invarian slider `wA + wP + wU === 100` (langkah 5), 4 preset wajib, peringkat baru, dan delta `Δ`. |
| 9 | **Validasi Survei Tidak Lengkap** | Feature | `tests/Feature/SurveyImportValidationTest.php` | Impor `survey_incomplete.csv` → baris tidak lengkap tercatat `is_valid = false` (dikecualikan dari kalkulasi IU), peringatan tampil, ringkasan jumlah valid vs ditolak akurat; plus uji rute `/survei/{token}` (cek usia ≥ 17 & berkepentingan, tanpa simpan PII/IP). |
| 10 | **Situs Gagal Dimuat & Ekspor** | Feature | `tests/Feature/FailedWebsiteAndExportTest.php` | Situs `gagal_dimuat` tetap tersimpan, dikecualikan dari min-max/peringkat snapshot tanpa error; ekspor PDF & XLSX mengembalikan HTTP `200` dengan *header* & isi berkas valid. |
| 11 | **Otorisasi RBAC (`pengelola` → 403)** | Feature | `tests/Feature/AuthorizationTest.php` | Peran `pengelola` mengakses `/impor/audit`, `/kelola/situs`, serta seluruh rute khusus `peneliti` (`/kelola/*`, `/impor/*`, `/verifikasi`, `/statistik`, `/snapshot`, `/pengguna`) → HTTP **`403 Forbidden`**. Peran `peneliti` mendapat `200`, tamu diarahkan ke `/login`, akun nonaktif ditolak. |

### 5.3 Pengujian Pendukung Tambahan
- `tests/Unit/NormalizerTest.php` — Menguji `UrlNormalizer` dan seluruh aturan `SelectorNormalizer` (termasuk panjang > 255 karakter).
- `tests/Unit/PriorityServiceTest.php` — Menguji klasifikasi Tertil (`ceil(n/3)`) untuk berbagai ukuran himpunan `n` (1, 2, 3, 4, 5, 6, 10) dan pengurutan menurun IPP.
- `tests/Unit/VerificationServiceTest.php` — Menguji konsistensi sampling ±10% deterministik dengan `Mt19937` pada *seed* yang sama.
- `tests/Unit/StatisticsServiceTest.php` — Menguji Wilcoxon, Kruskal-Wallis, Kendall W, Spearman, korelasi butir-total, dan Alfa Cronbach.

---

## 6. Rencana Bertahap Eksekusi

Setiap fase diakhiri dengan menjalankan `php artisan test` (plus `node --test tests/js/ipp.test.mjs` mulai Fase 4) hingga seluruh tes berstatus **PASS** serta merangkum file berubah dan verifikasi manual sesuai `AGENTS.md`:

- **Fase 1 — Inisialisasi Proyek, Skema 14 Tabel, Autentikasi & RBAC:** Scaffold Laravel, Breeze (Bahasa Indonesia), middleware `role` & `active`, 14 migrasi + 14 model + seeder wilayah IKN & akun awal, serta `AuthorizationTest`.
- **Fase 2 — CRUD Data Master & Normalizer:** CRUD `/kelola/wilayah`, `/kelola/instansi`, `/kelola/situs`, `/kelola/halaman` (maks. 5 halaman bertahap), `UrlNormalizer`, `SelectorNormalizer`, serta tata letak Blade WCAG 2.1 AA.
- **Fase 3 — Mesin Impor, Deduplikasi & Survei Publik:** `ImportService`, `DeduplicationService`, templat CSV baku, pratinjau-sebelum-simpan `/impor/{jenis}`, formulir publik `/survei/{token}` (tanpa PII/IP), plus `AuditDeduplicationTest` & `SurveyImportValidationTest`.
- **Fase 4 — Mesin Perhitungan Indeks, Snapshot, Peringkat & Simulasi Bobot:** `IndexCalculator`, `PriorityService`, `NumberFormatter`, halaman `/snapshot`, `/dashboard`, `/prioritas` (2 tab terpisah), `/situs/{website}`, `/simulasi` + `resources/js/ipp.js`, plus `IndexCalculatorTest`, `SnapshotPriorityTest`, `PriorityServiceTest`, dan `tests/js/ipp.test.mjs`.
- **Fase 5 — Verifikasi Manual, Analisis Statistik & Pelaporan Ekspor:** `VerificationService`, `StatisticsService`, `ReportService`, halaman `/verifikasi`, `/statistik`, `/laporan`, `/metodologi`, `/pengguna`, ekspor PDF/XLSX/SPSS-JASP, plus `FailedWebsiteAndExportTest`, `VerificationServiceTest`, dan `StatisticsServiceTest`.
- **Fase 6 — Audit Akhir WCAG 2.1 AA, Regresi Penuh & Dokumentasi:** Pemeriksaan kontras ≥ 4,5:1, tabel alternatif pada setiap grafik Chart.js, navigasi keyboard, verifikasi 100% Bahasa Indonesia, dan eksekusi seluruh test suite PHP + JS.
