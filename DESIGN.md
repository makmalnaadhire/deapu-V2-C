# DEAPU — Design System Reference
> Clinical blueprint on frosted paper — diadaptasi dari Ui (shadcn/ui) untuk Dasbor Evaluasi Portal Layanan Publik Kawasan Penyangga IKN dengan kepatuhan WCAG 2.1 Level AA.

**Theme:** Light  
**Stack:** Laravel Blade, Tailwind CSS v3, Alpine.js, Chart.js (DILARANG memakai syntax React, Next.js, Tailwind v4 `@theme`, atau Recharts).

---

## Tokens — Colors

Semua warna wajib menggunakan utility class dari `tailwind.config.js` dan CSS variables di `resources/css/app.css`. Dilarang memakai warna hex hardcode atau class bawaan Tailwind (`gray-*`, `slate-*`, `zinc-*`, `blue-*`) untuk permukaan, teks, maupun border utama.

| Name | Hex | CSS Variable | Tailwind Class | Role |
|------|-----|--------------|----------------|------|
| Canvas | `#f5f5f5` | `--color-canvas` | `bg-canvas` | Latar halaman utama, secondary surface, input resting state |
| Paper | `#ffffff` | `--color-paper` | `bg-paper` | Permukaan card, modal, panel tabel, header, footer |
| Surface Alt | `#fafafa` | `--color-surface-alt` | `bg-surface-alt` | Sidebar, header tabel (`thead`), subtle card variant |
| Ink | `#0a0a0a` | `--color-ink` | `text-ink` / `bg-ink` | Teks utama, heading, ikon aktif, tombol primary filled |
| Ink Soft | `#171717` | `--color-ink-soft` | `text-ink-soft` / `bg-ink-soft` | Hover tombol primary, badge solid, teks kuat sekunder |
| Mid Gray | `#525252` | `--color-mid-gray` | `text-mid-gray` | Teks sekunder, label, placeholder, metadata (lolos WCAG AA ≥ 4.5:1 di atas `#f5f5f5` dan `#ffffff`; DILARANG pakai `#737373`) |
| Hairline | `#e5e5e5` | `--color-hairline` | `border-hairline` | Border card, garis tabel, pemisah section, outline tombol sekunder (bukan batas kontrol form) |
| Control Border | `#8a8a8a` | `--color-control-border` | `border-control` | Batas input, select, textarea, radio, checkbox. Terukur 3,45:1 di atas `#ffffff` dan 3,17:1 di atas `#f5f5f5` (WCAG 1.4.11). Hairline hanya 1,26:1 sehingga tidak boleh dipakai untuk kontrol form |

### Semantic Audit Colors (Lighthouse, WAVE, IBM EAC, WCAG)
Wajib dipakai bersama **ikon atau label teks** (jangan hanya mengandalkan warna untuk membedakan status).

| Status | Text / Border (`DEFAULT`) | Surface (`bg`) | Tailwind Class | Kegunaan |
|--------|---------------------------|----------------|----------------|----------|
| Pass / Baik | `#15803d` | `#f0fdf4` | `text-pass`, `bg-pass-bg`, `border-pass` | Skor baik (≥ 90), lolos WCAG, status selesai |
| Warning / Perlu Perbaikan | `#a16207` | `#fefce8` | `text-warning`, `bg-warning-bg`, `border-warning` | Skor sedang (50–89), alert WAVE, prioritas menengah |
| Fail / Kritis | `#b91c1c` | `#fef2f2` | `text-fail`, `bg-fail-bg`, `border-fail` | Skor buruk (< 50), error kritis, aksi destruktif (Hapus) |

---

## Tokens — Typography

- **Font Family:** `Geist` (dimuat via Google Fonts di `layouts/app.blade.php` & `layouts/guest.blade.php`, terdaftar sebagai `font-sans`).
- **Weights:** `400` (body), `500` (button, label, navigasi), `600` (heading, angka metrik), `700` (hanya jika diperlukan pada angka KPI utama).
- **Scale & Tracking:**
  - **Caption / Label Metrik:** `text-xs` (12px), `uppercase tracking-wider text-mid-gray font-medium`
  - **Body / Tabel:** `text-sm` (14px), `text-ink leading-relaxed` (jangan set teks utama di bawah 14px)
  - **Subheading / Judul Card:** `text-base` atau `text-lg` (16–18px), `font-semibold text-ink tracking-tight`
  - **Page Title:** `text-2xl` (24px) atau `text-3xl` (30px), `font-semibold text-ink tracking-tight`
  - **KPI Stat Value:** `text-3xl` atau `text-4xl` (30–36px), `font-semibold text-ink tracking-tight tabular-nums`

---

## Tokens — Layout, Spacing & Radius

- **Container:** `max-w-7xl mx-auto px-4 sm:px-6 lg:px-8`
- **Card Padding:** `p-5` (20px) atau `p-6` (24px)
- **Border Radius (WAJIB, abaikan 18px/24px):**
  - Card, panel, modal, tabel wrapper: `rounded-card` (`10px`)
  - Button, input, select, badge, tab, alert: `rounded-control` (`6px`)
- **Elevation:** Flat dan presisi. Andalkan `border border-hairline` di atas `bg-paper` (boleh tambah `shadow-sm` sangat tipis hanya pada dropdown/popover, tanpa shadow tebal atau gradien).

---

## Component Patterns (Blade + Tailwind v3)

- **Primary Filled Button:** `bg-ink text-paper hover:bg-ink-soft rounded-control px-4 py-2 text-sm font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2`
- **Secondary Button:** `bg-canvas text-ink border border-hairline hover:bg-surface-alt rounded-control px-4 py-2 text-sm font-medium`
- **Outline / Ghost Button:** `bg-paper text-ink border border-hairline hover:bg-canvas rounded-control px-3 py-2 text-sm font-medium`
- **Destructive Button:** `bg-fail text-paper rounded-control px-4 py-2 text-sm font-medium` atau outline `bg-fail-bg text-fail border border-fail/30 rounded-control px-3 py-2 text-sm font-medium`
- **Card:** `bg-paper border border-hairline rounded-card p-5`
- **Input / Select:** `bg-paper text-ink placeholder:text-mid-gray border border-control rounded-control px-3 py-2 text-sm focus:border-ink focus:ring-1 focus:ring-ink`
- **Status Badge:** `inline-flex items-center gap-1.5 rounded-control px-2.5 py-0.5 text-xs font-medium` + kombinasi `bg-pass-bg text-pass`, `bg-warning-bg text-warning`, atau `bg-fail-bg text-fail`.
- **Data Table:** Dibungkus `bg-paper border border-hairline rounded-card overflow-hidden`. Gunakan `thead` dengan `bg-surface-alt border-b border-hairline text-xs uppercase tracking-wider text-mid-gray` dan `<th scope="col">`. Angka skor wajib pakai `tabular-nums`.

---

## Chart.js Rules

- Baca warna langsung dari token yang sama:
  - Gridlines & border axis: `#e5e5e5` (`--color-hairline`)
  - Label tick & legend: `#525252` (`--color-mid-gray`), font `Geist`
  - Garis/bar utama (netral/perbandingan): `#0a0a0a` dan `#525252`
  - Status evaluasi (Pass / Warning / Fail): `#15803d`, `#a16207`, `#b91c1c`
- Jangan gunakan warna neon, gradien mencolok, atau shadow pada bar/line chart.
- Setiap `<canvas>` Chart.js wajib disertai tabel data alternatif yang dapat diakses sesuai aturan nomor 6 di `AGENTS.md`.

---

## Accessibility (WCAG 2.1 Level AA) Checklist

- Setiap elemen interaktif (button, link, input, tab Alpine.js) wajib memiliki state `focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2`.
- Semua ikon dekoratif wajib diberi `aria-hidden="true"`; tombol berbasis ikon wajib memiliki `aria-label`.
- Struktur heading berurutan (`h1` → `h2` → `h3`) tanpa melompati level.
- Gunakan HTML semantik (`<header>`, `<nav>`, `<main>`, `<footer>`, `<table>` dengan `scope`).

---

## Strict Do's and Don'ts

### Do
- Gunakan `tabular-nums` untuk semua angka skor, persentase, dan tabel evaluasi agar kolom angka sejajar rapi.
- Gunakan ikon thin-stroke (Heroicons outline / Lucide `stroke-width="1.75"`) dengan ukuran konsisten `w-4 h-4` atau `w-5 h-5`.
- Jaga tampilan tetap padat, objektif, dan klinis seperti instrumen audit.

### Don't
- Dilarang menulis warna hex langsung di class Tailwind (misal `bg-[#f5f5f5]`) atau memakai `slate-*`/`gray-*`/`blue-*`.
- Dilarang memakai `#737373` untuk teks.
- Dilarang memakai `rounded-2xl`, `rounded-3xl`, atau `rounded-full` untuk card, button, maupun input (kecuali avatar/titik indikator kecil).
- Dilarang menambahkan gradien, ilustrasi dekoratif, atau animasi berlebihan.