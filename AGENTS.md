# Aturan Kerja Agen (DEAPU)

1. Sumber kebenaran tunggal adalah `docs/PRD.md`. Baca sebelum menulis kode di setiap fase.
2. DILARANG mengubah rumus matematika di Bagian 4.3 tanpa instruksi eksplisit.
3. Simpan perhitungan dalam presisi penuh (double); bulatkan 1 angka desimal (HALF_UP, koma) hanya pada lapisan tampilan/ekspor.
4. DILARANG menganggap fase selesai sebelum menjalankan `php artisan test` dan memastikan semua tes (termasuk skenario black-box yang relevan) berstatus PASS.
5. Seluruh teks antarmuka (label, tombol, pesan validasi, status, judul halaman) WAJIB Bahasa Indonesia.
6. Patuhi WCAG 2.1 AA: kontras teks >= 4.5:1, semua form berlabel eksplisit, fokus keyboard terlihat, dan setiap grafik Chart.js memiliki tabel data alternatif.
7. Jangan menyimpan data pribadi responden (nama, email, alamat IP) pada fitur survei.
8. Setelah setiap fase selesai, ringkas file yang diubah, hasil `php artisan test`, dan hal yang perlu diverifikasi secara manual.

## Design System & UI Rules
Untuk setiap perubahan tampilan Blade, Tailwind CSS, Alpine.js, atau Chart.js, ikuti ketat aturan visual, token `tailwind.config.js`, dan standar WCAG 2.1 AA di bawah ini. Setiap kali mengubah file frontend (Blade, CSS, atau JS), wajib jalankan `npm run build` dan pastikan kompilasi berhasil tanpa error sebelum menganggap tugas selesai:
@[Design System](./DESIGN.md)