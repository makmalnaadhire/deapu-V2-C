# DEAPU: Sistem Desain

> Instrumen ukur, bukan brosur. Permukaan terang dan tenang, satu warna petrol untuk tindakan, dan mistar 0 sampai 100 sebagai tanda khasnya.

**Tema:** terang
**Stack:** Laravel Blade, Tailwind CSS v3, Alpine.js, Chart.js. DILARANG memakai sintaks React, Next.js, Tailwind v4 `@theme`, atau Recharts.

Sumber nilai: `resources/css/app.css` (variabel CSS) dan `tailwind.config.js` (kelas). Jika dokumen ini berbeda dari kedua berkas itu, perbaiki dokumennya.

---

## Warna

Semua warna wajib lewat token. Dilarang memakai hex langsung atau warna bawaan Tailwind (`slate-*`, `blue-*`, `emerald-*`, dan seterusnya). Aturan ini diperiksa otomatis oleh `WcagAndLocalizationAuditTest`. Pengecualian: `resources/views/pdf/`, karena DomPDF tidak membaca Tailwind.

### Netral

| Token | Hex | Kelas | Dipakai untuk |
|---|---|---|---|
| Canvas | `#f2f6f6` | `bg-canvas` | Latar halaman, hover halus |
| Paper | `#ffffff` | `bg-paper` | Kartu, tabel, modal, header halaman |
| Surface Alt | `#f7fafa` | `bg-surface-alt` | Kepala tabel, varian kartu |
| Ink | `#13262b` | `text-ink` | Teks utama |
| Mid Gray | `#4a5d63` | `text-mid-gray` | Teks sekunder (6,35:1 di atas canvas) |
| Hairline | `#d9e3e4` | `border-hairline` | Tepi kartu dan pemisah. Bukan untuk kontrol form |
| Control | `#768a90` | `border-control` | Tepi input, select, checkbox, tombol sekunder (3,62:1 di atas paper) |

### Merek

| Token | Hex | Kelas | Dipakai untuk |
|---|---|---|---|
| Brand | `#0b5563` | `bg-brand`, `text-brand` | Tombol utama, tautan, tab terpilih, cincin fokus |
| Brand Strong | `#083f4a` | `bg-brand-strong` | Hover tombol utama |
| Brand Soft | `#e2f0f1` | `bg-brand-soft` | Pilihan aktif, lencana netral |
| Brand Line | `#b4d3d7` | `border-brand-line` | Tepi permukaan Brand Soft |
| Nav | `#083a44` | `bg-nav` | Sidebar, header publik, hero |
| Nav Active | `#115563` | `bg-nav-active` | Menu aktif dan hover di atas Nav |
| Nav Ink | `#e3eff1` | `text-nav-ink` | Teks di atas Nav |
| Nav Muted | `#a6c6cc` | `text-nav-muted` | Teks sekunder di atas Nav (6,81:1) |

### Status audit

Wajib disertai ikon atau teks. Jangan dipakai sebagai hiasan atau warna seri grafik.

| Status | Teks dan tepi | Latar | Arti |
|---|---|---|---|
| Pass | `#157347` | `#eaf6ef` | Baik, Lulus, Tingkatan 3 |
| Warning | `#8f5a00` | `#fdf5e0` | Perlu Perbaikan, Tingkatan 2, catatan |
| Fail | `#b42318` | `#fdefed` | Kritis, Tingkatan 1, tindakan menghapus |

### Seri grafik

Urutannya tetap dan tidak diputar ulang. Lolos uji pembedaan buta warna (protan, deutan, tritan) dan kontras 3:1 di atas paper.

| Seri | Hex | Pola isi |
|---|---|---|
| 1: IA, Seluler | `#00869c` | polos |
| 2: IP, Komputer | `#c08400` | garis diagonal |
| 3: IU | `#8e4b9e` | titik |
| Gabungan: IPP | Ink `#13262b` | kisi |

---

## Tipografi

- **Huruf:** Geist variabel, disimpan di `resources/fonts/` (lisensi OFL). Jangan memuat huruf dari layanan pihak ketiga.
- **Bobot:** 400 isi, 500 tombol dan label, 600 judul dan angka. Bobot 700 tidak dipakai.
- **Judul halaman:** `text-2xl font-semibold tracking-tight`. Hero beranda: sampai `text-5xl`.
- **Judul kartu:** `text-base` atau `text-lg`, `font-semibold`.
- **Label:** `text-xs` atau `text-sm`, huruf kalimat. Dilarang huruf kapital semua.
- **Angka:** wajib `tabular-nums` pada skor, tabel, dan penghitung waktu.

---

## Bentuk dan ukuran

- **Kontainer:** `max-w-7xl mx-auto px-4 sm:px-6 lg:px-8`
- **Radius:** `rounded-card` (10px) untuk kartu, panel, dan modal; `rounded-control` (6px) untuk tombol, input, tab, dan lencana. Bulat penuh hanya untuk avatar, titik, dan saklar.
- **Tinggi:** semua tombol, input, select, dan tab minimal 44px. Input dan select sudah diatur di `@layer base`; tombol memakai `min-h-[44px]`.
- **Kedalaman:** datar. Pakai `border border-hairline`. Bayangan hanya untuk menu dan modal. Tanpa gradien dan tanpa blur.

---

## Komponen

- **Tombol utama:** `inline-flex min-h-[44px] items-center justify-center rounded-control bg-brand px-4 text-sm font-medium text-paper hover:bg-brand-strong` ditambah kelas fokus. Satu tombol utama per bagian.
- **Tombol sekunder:** sama, dengan `border border-control bg-paper text-ink hover:bg-canvas`.
- **Tombol hapus:** `bg-fail text-paper`, atau `bg-fail-bg text-fail` di dalam tabel.
- **Fokus di latar terang:** `focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2`
- **Fokus di atas Nav:** `focus-visible:ring-paper focus-visible:ring-offset-nav`
- **`<x-mistar-skor>`:** mistar 0 sampai 100. Hiasan visual (`aria-hidden`), jadi angka dan statusnya wajib tertulis di dekatnya. `ambang` menampilkan zona Google Lighthouse dan hanya sah untuk skor Lighthouse.
- **`<x-snapshot-warnings ringkas>`:** catatan snapshot yang tertutup di awal, dipakai di Dasbor.
- **`<x-saklar-gerak varian="gelap">`:** saklar animasi di atas Nav.

## Nama tindakan

Satu tindakan satu nama di seluruh aplikasi: **Masuk**, **Pindai URL**, **Buka Dasbor**.

---

## Grafik (Chart.js)

- Warna dibaca dari variabel CSS di `resources/js/app.js`, tidak ditulis ulang.
- Grafik per situs memakai batang mendatar. Tingginya mengikuti jumlah situs, dan label menjadi dua baris di layar sempit.
- IPP Penuh dan IPP Teknis tidak boleh berada di satu grafik.
- Setiap `<canvas>` wajib memakai `<x-accessible-chart>` dan punya tabel data alternatif.

---

## Gerakan

Hanya untuk menjawab tindakan pengguna, paling lama 200ms, dan selalu mati saat `prefers-reduced-motion` atau saklar "Kurangi animasi" aktif.

- Tombol mengecil ke 98% saat ditekan.
- Bulatan saklar bergeser.
- Panel status yang baru muncul memakai kelas `.muncul`.

Dilarang: animasi saat digulir, parallax, angka berputar, kemiringan 3D, dan kursor khusus.

---

## Aksesibilitas (WCAG 2.1 Level AA)

- Kontras teks minimal 4,5:1 dan tepi kontrol 3:1.
- Setiap elemen interaktif punya fokus yang terlihat.
- Ikon hiasan memakai `aria-hidden="true"`; tombol ikon punya `aria-label`.
- Tajuk berurutan tanpa melompati tingkat.
- Tabel yang bisa digulir memakai `tabindex="0"`, `role="region"`, dan label.
