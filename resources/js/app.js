import './bootstrap';

import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import * as DeapuIpp from './ipp';

window.Alpine = Alpine;
window.DeapuIpp = DeapuIpp;

// Pilihan "Kurangi animasi" (WCAG 2.3.3). Kelas awal dipasang skrip di <head>
// (resources/views/partials/kurangi-gerak-head.blade.php) dengan kunci penyimpanan yang sama.
const KUNCI_GERAK = 'deapu-kurangi-gerak';
const KUERI_GERAK_SISTEM = '(prefers-reduced-motion: reduce)';
const animasiBawaanChart = Chart.defaults.animation;

const bacaPilihanGerak = () => {
    try {
        return window.localStorage.getItem(KUNCI_GERAK);
    } catch {
        return null;
    }
};

const terapkanGerak = (kurangi) => {
    document.documentElement.classList.toggle('kurangi-gerak', kurangi);
    Chart.defaults.animation = kurangi ? false : animasiBawaanChart;
    // Grafik yang sudah tergambar ikut berubah tanpa muat ulang halaman.
    Object.values(Chart.instances).forEach((chart) => {
        chart.options.animation = kurangi ? false : animasiBawaanChart;
        chart.update('none');
    });
};

terapkanGerak(document.documentElement.classList.contains('kurangi-gerak'));

// Selama pengguna belum memilih sendiri, ikuti perubahan pengaturan sistem operasi.
window.matchMedia(KUERI_GERAK_SISTEM).addEventListener('change', (event) => {
    if (bacaPilihanGerak() === null) {
        terapkanGerak(event.matches);
        window.dispatchEvent(new CustomEvent('deapu-gerak', { detail: event.matches }));
    }
});

Alpine.data('deapuSaklarGerak', () => ({
    aktif: document.documentElement.classList.contains('kurangi-gerak'),
    pengumuman: '',

    init() {
        window.addEventListener('deapu-gerak', (event) => {
            this.aktif = event.detail;
        });
    },

    ubah() {
        this.aktif = !this.aktif;
        try {
            window.localStorage.setItem(KUNCI_GERAK, this.aktif ? '1' : '0');
        } catch {
            // Penyimpanan lokal tidak tersedia: pilihan tetap berlaku sampai halaman ditutup.
        }
        terapkanGerak(this.aktif);
        this.pengumuman = this.aktif ? 'Animasi dikurangi' : 'Animasi diaktifkan';
    },
}));

// Kerangka aplikasi: sidebar off-canvas di bawah lg. Saat tertutup, sidebar dibuat inert agar
// tautan yang tidak terlihat tidak bisa difokus (berlaku juga saat zoom 200% menurunkan lebar viewport).
const DESKTOP_QUERY = '(min-width: 1024px)';

Alpine.data('deapuShell', () => ({
    sidebarOpen: false,
    isDesktop: window.matchMedia(DESKTOP_QUERY).matches,

    init() {
        const mq = window.matchMedia(DESKTOP_QUERY);
        mq.addEventListener('change', (event) => {
            this.isDesktop = event.matches;
            if (event.matches) this.sidebarOpen = false;
        });
    },

    get sidebarHidden() {
        return !this.isDesktop && !this.sidebarOpen;
    },

    openSidebar() {
        this.sidebarOpen = true;
        this.$nextTick(() => this.$refs.sidebarClose?.focus());
    },

    closeSidebar() {
        if (!this.sidebarOpen) return;
        this.sidebarOpen = false;
        this.$nextTick(() => this.$refs.sidebarToggle?.focus());
    },
}));

// Komponen Alpine.js untuk halaman Simulasi Bobot (/simulasi)
Alpine.data('deapuSimulation', (initialSites = []) => ({
    initialSites,
    activePreset: 'setara',
    isExactEqual: true,
    sliders: { ...DeapuIpp.PRESETS.setara.sliders },
    rows: [],
    // Ringkasan untuk wilayah status. Ditunda 700 ms agar pembaca layar hanya membacakan
    // hasil akhir setelah slider berhenti digeser, bukan setiap langkah 5% (WCAG 4.1.3).
    announcement: '',
    announceTimer: null,
    // Saringan "Hanya tampilkan yang berubah": hanya menyembunyikan baris, tidak mengubah perhitungan.
    hanyaBerubah: false,

    init() {
        this.recalculate(false);
    },

    get barisTampil() {
        return this.hanyaBerubah ? this.rows.filter((row) => row.delta_peringkat !== 0) : this.rows;
    },

    ringkasanSaring() {
        const berubah = this.rows.filter((row) => row.delta_peringkat !== 0).length;
        return this.hanyaBerubah
            ? `Menampilkan ${berubah} dari ${this.rows.length} portal`
            : `${berubah} dari ${this.rows.length} portal berubah peringkat`;
    },

    kelasBaris(delta) {
        if (delta > 0) return 'bg-warning-bg';
        if (delta < 0) return 'bg-pass-bg';
        return 'bg-paper';
    },

    weightText(key) {
        return this.isExactEqual ? '33,3 persen (sepertiga)' : `${this.sliders[key]} persen`;
    },

    // Teks terlihat pada kolom Perubahan, sehingga perubahan tidak hanya ditandai warna (WCAG 1.4.1).
    deltaText(delta) {
        if (delta > 0) return `Naik ${delta}`;
        if (delta < 0) return `Turun ${Math.abs(delta)}`;
        return 'Tetap';
    },

    scheduleAnnouncement() {
        window.clearTimeout(this.announceTimer);
        this.announceTimer = window.setTimeout(() => {
            const berubah = this.rows.filter((row) => row.delta_peringkat !== 0).length;
            const teratas = this.rows[0];
            const bobot = `Bobot Aksesibilitas ${this.weightText('wA')}, Performa ${this.weightText('wP')}, Usability ${this.weightText('wU')}.`;
            const perubahan = berubah === 0
                ? 'Tidak ada perubahan peringkat.'
                : `${berubah} portal berubah peringkat.`;
            const puncak = teratas ? ` Prioritas tertinggi: ${teratas.nama}, IPP ${teratas.ipp_simulasi_formatted}.` : '';
            this.announcement = `${bobot} ${perubahan}${puncak}`;
        }, 700);
    },

    applyPreset(presetKey) {
        const preset = DeapuIpp.PRESETS[presetKey];
        if (!preset) return;

        this.activePreset = preset.key;
        this.isExactEqual = preset.isExactEqual;
        this.sliders = { ...preset.sliders };
        this.recalculate(true);
    },

    onSlide(key, rawValue) {
        this.activePreset = 'kustom';
        this.isExactEqual = false;
        this.sliders = DeapuIpp.rebalanceSliders(this.sliders, key, Number(rawValue));
        this.recalculate(true);
    },

    recalculate(announce = false) {
        const weights = DeapuIpp.slidersToWeights(this.sliders, this.isExactEqual);
        this.rows = DeapuIpp.simulateGroup(this.initialSites, weights);
        if (announce) this.scheduleAnnouncement();
    },

    format(val) {
        return DeapuIpp.formatScore(val);
    },

    tierClass(tier) {
        if (tier === 1) return 'bg-fail-bg text-fail border-fail';
        if (tier === 2) return 'bg-warning-bg text-warning border-warning';
        return 'bg-pass-bg text-pass border-pass';
    },
}));

// Survei publik (/survei/{token}): penghitung butir dan validasi butir kosong di sisi klien.
// Validasi server tetap berjalan; ini hanya mencegah pengiriman yang pasti ditolak.
Alpine.data('deapuSurvei', (usiaAwal = '', berkepentinganAwal = '', butir = []) => ({
    usia: usiaAwal,
    berkepentingan: berkepentinganAwal,
    butir,
    terjawab: 0,
    kosong: [],
    sudahMencoba: false,

    init() {
        this.hitungUlang();
    },

    get tidakMemenuhi() {
        return this.usia === 'tidak' || this.berkepentingan === 'tidak';
    },

    sudahDijawab(item) {
        return this.$root.querySelector(`input[type="radio"][name="${item.nama}"]:checked`) !== null;
    },

    // Penghitung hanya teks terlihat biasa, tidak diumumkan setiap jawaban berubah.
    hitungUlang() {
        this.terjawab = this.butir.filter((item) => this.sudahDijawab(item)).length;
        if (this.sudahMencoba) {
            this.kosong = this.butir.filter((item) => !this.sudahDijawab(item));
        }
    },

    tandai(kunci) {
        return this.kosong.some((item) => item.kunci === kunci);
    },

    kirim(event) {
        if (this.tidakMemenuhi) return;

        this.sudahMencoba = true;
        this.hitungUlang();
        if (this.kosong.length === 0) return;

        event.preventDefault();
        this.$nextTick(() => this.$refs.ringkasanKosong?.focus());
    },

    fokusButir(item) {
        const pilihan = document.getElementById(item.id);
        if (!pilihan) return;
        pilihan.focus();
        pilihan.closest('fieldset')?.scrollIntoView({ block: 'center' });
    },
}));

Alpine.data('deapuPublicScanner', (scanEndpoint, csrfToken) => ({
    // Alamat dari formulir beranda (/cek?url=...) langsung terisi; pengguna tetap menekan tombolnya sendiri.
    url: new URLSearchParams(window.location.search).get('url') ?? '',
    strategy: 'mobile',
    isScanning: false,
    elapsedSeconds: 0,
    timerId: null,
    errorMessage: '',
    // Teks wilayah status yang selalu ada di DOM. Pengumuman dibatasi tiap 10 detik
    // agar pembaca layar tidak membacakan penghitung detik setiap detik (WCAG 4.1.3).
    announcement: '',

    focusUrlInput() {
        this.$nextTick(() => document.getElementById('scan-url')?.focus());
    },

    async submitScan() {
        this.errorMessage = '';
        this.announcement = '';
        const cleanedUrl = this.url.trim();

        if (!cleanedUrl) {
            this.errorMessage = 'Alamat URL wajib diisi sebelum memulai pemindaian.';
            this.focusUrlInput();
            return;
        }

        this.isScanning = true;
        this.elapsedSeconds = 0;
        this.announcement = 'Pemindaian dimulai. Proses umumnya memerlukan 15 sampai 40 detik.';
        let redirecting = false;

        this.timerId = window.setInterval(() => {
            this.elapsedSeconds += 1;
            if (this.elapsedSeconds % 10 === 0) {
                this.announcement = `Pemindaian masih berjalan, ${this.elapsedSeconds} detik.`;
            }
        }, 1000);

        try {
            const response = await window.fetch(scanEndpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    url: cleanedUrl,
                    strategy: this.strategy,
                }),
            });

            let payload = null;
            try {
                payload = await response.json();
            } catch {
                payload = null;
            }

            if (response.ok && payload && payload.redirect_url) {
                redirecting = true;
                this.announcement = 'Pemindaian selesai. Membuka halaman hasil.';
                try {
                    window.sessionStorage.setItem('deapu-hasil-baru', '1');
                } catch {
                    // Penyimpanan sesi tidak tersedia: hasil tetap terbuka, hanya fokus judul yang dilewati.
                }
                window.location.assign(payload.redirect_url);
                return;
            }

            if (response.status === 429) {
                this.errorMessage = 'Batas pemindaian tercapai (maksimal 5 pemindaian setiap 10 menit). Silakan tunggu beberapa menit sebelum mencoba lagi.';
                return;
            }

            this.errorMessage = (payload && payload.message)
                ? payload.message
                : 'Pemindaian gagal diproses. Pastikan alamat URL diawali http:// atau https:// dan dapat diakses publik.';
        } catch {
            this.errorMessage = 'Sambungan ke peladen terputus saat memindai URL. Periksa koneksi jaringan Anda lalu coba kembali.';
        } finally {
            if (!redirecting) {
                if (this.timerId) {
                    window.clearInterval(this.timerId);
                    this.timerId = null;
                }
                this.isScanning = false;
                if (this.errorMessage) this.focusUrlInput();
            }
        }
    },

    progressPercent() {
        return Math.min(95, Math.round((this.elapsedSeconds / 35) * 100));
    },
}));

Alpine.data('deapuPublicScanResult', (shareUrl) => ({
    activeTab: 'performa',
    copied: false,
    tabOrder: ['performa', 'aksesibilitas', 'usability'],
    checklist: [
        {
            id: 'visibilitas-status',
            heuristic: 'Visibilitas Status Sistem',
            label: 'Identitas instansi dan posisi halaman saat ini terlihat jelas di bagian atas situs.',
            checked: false,
        },
        {
            id: 'bahasa-layanan',
            heuristic: 'Kesesuaian dengan Dunia Nyata',
            label: 'Istilah menu layanan ditulis dalam bahasa warga yang lugas, bukan singkatan birokrasi internal.',
            checked: false,
        },
        {
            id: 'kendali-navigasi',
            heuristic: 'Kendali dan Kebebasan Pengguna',
            label: 'Pengguna dapat kembali ke beranda atau membatalkan pencarian tanpa terjebak di halaman buntu.',
            checked: false,
        },
        {
            id: 'konsistensi-pola',
            heuristic: 'Konsistensi dan Standar',
            label: 'Gaya tombol, menu navigasi, dan tata letak antarhalaman layanan terasa seragam.',
            checked: false,
        },
        {
            id: 'pencegahan-galat',
            heuristic: 'Pencegahan Kesalahan',
            label: 'Formulir pencarian atau layanan memberi petunjuk format isian sebelum pengguna mengirim data.',
            checked: false,
        },
        {
            id: 'kemudahan-temu',
            heuristic: 'Pengenalan daripada Mengingat',
            label: 'Layanan publik utama dapat ditemukan langsung dari beranda tanpa harus menebak struktur menu.',
            checked: false,
        },
        {
            id: 'kerapian-visual',
            heuristic: 'Desain Estetis dan Ringkas',
            label: 'Halaman tidak dipenuhi spanduk bergulir atau pengumuman tumpang-tindih yang menutupi isi layanan.',
            checked: false,
        },
        {
            id: 'bantuan-kontak',
            heuristic: 'Bantuan dan Dokumentasi',
            label: 'Tersedia informasi jam layanan, panduan persyaratan, atau saluran pengaduan yang aktif.',
            checked: false,
        },
    ],

    init() {
        // Setelah pemindaian baru, pindahkan fokus ke judul hasil agar pengguna keyboard
        // dan pembaca layar tahu halaman telah berganti (WCAG 2.4.3).
        let isFresh = false;
        try {
            isFresh = window.sessionStorage.getItem('deapu-hasil-baru') === '1';
            window.sessionStorage.removeItem('deapu-hasil-baru');
        } catch {
            isFresh = false;
        }
        if (isFresh) this.$nextTick(() => this.$refs.judulHasil?.focus());
    },

    selectTab(tabId) {
        this.activeTab = tabId;
    },

    onTabKeydown(event, currentTab) {
        const currentIndex = this.tabOrder.indexOf(currentTab);
        if (currentIndex === -1) return;

        let nextIndex = null;
        if (event.key === 'ArrowRight') {
            nextIndex = (currentIndex + 1) % this.tabOrder.length;
        } else if (event.key === 'ArrowLeft') {
            nextIndex = (currentIndex - 1 + this.tabOrder.length) % this.tabOrder.length;
        } else if (event.key === 'Home') {
            nextIndex = 0;
        } else if (event.key === 'End') {
            nextIndex = this.tabOrder.length - 1;
        }

        if (nextIndex === null) return;

        event.preventDefault();
        const nextTab = this.tabOrder[nextIndex];
        this.activeTab = nextTab;
        const button = document.getElementById(`tab-btn-${nextTab}`);
        if (button) button.focus();
    },

    async copyShareLink() {
        try {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(shareUrl);
            } else {
                const temp = document.createElement('textarea');
                temp.value = shareUrl;
                temp.setAttribute('readonly', '');
                temp.style.position = 'absolute';
                temp.style.left = '-9999px';
                document.body.appendChild(temp);
                temp.select();
                document.execCommand('copy');
                document.body.removeChild(temp);
            }
            this.copied = true;
            window.setTimeout(() => {
                this.copied = false;
            }, 2500);
        } catch {
            this.copied = false;
        }
    },

    get checkedCount() {
        return this.checklist.filter((item) => item.checked).length;
    },

    resetChecklist() {
        this.checklist.forEach((item) => {
            item.checked = false;
        });
    },
}));

Alpine.start();

// Inisialisasi grafik Chart.js pada halaman Dasbor (/dashboard) dan Hasil Pindai Publik (/cek/{uuid})
document.addEventListener('DOMContentLoaded', async () => {
    // Lebar label dihitung dari huruf yang sudah dimuat; tanpa ini label terpanjang terpotong.
    await document.fonts?.load("12px 'Geist'").catch(() => {});

    const rootStyles = getComputedStyle(document.documentElement);
    const readToken = (name, fallback) => rootStyles.getPropertyValue(name).trim() || fallback;

    const tokens = {
        ink: readToken('--color-ink', '#13262b'),
        midGray: readToken('--color-mid-gray', '#4a5d63'),
        hairline: readToken('--color-hairline', '#d9e3e4'),
        paper: readToken('--color-paper', '#ffffff'),
        pass: readToken('--color-pass', '#157347'),
        warning: readToken('--color-warning', '#8f5a00'),
        fail: readToken('--color-fail', '#b42318'),
        seri1: readToken('--color-seri-1', '#00869c'),
        seri2: readToken('--color-seri-2', '#c08400'),
        seri3: readToken('--color-seri-3', '#8e4b9e'),
    };

    const chartFont = {
        family: "'Geist', ui-sans-serif, system-ui, sans-serif",
        size: 12,
    };

    // Pola isi agar seri grafik tetap terbedakan tanpa mengandalkan warna (WCAG 1.4.1).
    // Pola memakai garis warna paper di atas warna dasar seri; legenda ikut menampilkan pola yang sama.
    const makePattern = (baseColor, kind) => {
        if (kind === 'solid') return baseColor;
        const size = 8;
        const tile = document.createElement('canvas');
        tile.width = size;
        tile.height = size;
        const ctx = tile.getContext('2d');
        ctx.fillStyle = baseColor;
        ctx.fillRect(0, 0, size, size);
        ctx.strokeStyle = tokens.paper;
        ctx.fillStyle = tokens.paper;
        ctx.lineWidth = 1.5;
        if (kind === 'diagonal') {
            ctx.beginPath();
            ctx.moveTo(0, size);
            ctx.lineTo(size, 0);
            ctx.moveTo(-size / 2, size / 2);
            ctx.lineTo(size / 2, -size / 2);
            ctx.moveTo(size / 2, size * 1.5);
            ctx.lineTo(size * 1.5, size / 2);
            ctx.stroke();
        } else if (kind === 'dots') {
            ctx.beginPath();
            ctx.arc(size / 2, size / 2, 1.6, 0, Math.PI * 2);
            ctx.fill();
        } else if (kind === 'cross') {
            ctx.beginPath();
            ctx.moveTo(size / 2, 0);
            ctx.lineTo(size / 2, size);
            ctx.moveTo(0, size / 2);
            ctx.lineTo(size, size / 2);
            ctx.stroke();
        }
        return ctx.createPattern(tile, 'repeat') ?? baseColor;
    };

    // Animasi grafik diatur oleh terapkanGerak() di atas (saklar dan pengaturan sistem).

    const commonTooltip = {
        backgroundColor: tokens.ink,
        titleColor: tokens.paper,
        bodyColor: tokens.paper,
        titleFont: chartFont,
        bodyFont: chartFont,
        cornerRadius: 6,
        padding: 10,
    };

    const scanPayload = window.__DEAPU_PUBLIC_SCAN_CHART__;
    const scanCanvas = document.getElementById('chart-public-scan-scores');
    if (scanCanvas && Array.isArray(scanPayload) && scanPayload.length > 0) {
        const barColors = scanPayload.map((item) => {
            if (item.score >= 90) return tokens.pass;
            if (item.score >= 50) return tokens.warning;
            return tokens.fail;
        });

        new Chart(scanCanvas, {
            type: 'bar',
            data: {
                // Status tertulis pada label sumbu agar tidak hanya disampaikan lewat warna batang (WCAG 1.4.1)
                labels: scanPayload.map((item) => {
                    if (!item.status) return item.label;
                    return scanCanvas.parentElement.clientWidth < 520 ? [item.label, item.status] : `${item.label}: ${item.status}`;
                }),
                datasets: [{
                    label: 'Skor Kategori (0 sampai 100)',
                    data: scanPayload.map((item) => item.score),
                    backgroundColor: barColors,
                    borderRadius: 4,
                    maxBarThickness: 44,
                }],
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: {
                        beginAtZero: true,
                        max: 100,
                        border: { color: tokens.hairline },
                        grid: { color: tokens.hairline },
                        ticks: { color: tokens.midGray, font: chartFont },
                        title: {
                            display: true,
                            text: 'Skor Evaluasi Lighthouse (0 sampai 100)',
                            color: tokens.midGray,
                            font: chartFont,
                        },
                    },
                    y: {
                        border: { color: tokens.hairline },
                        grid: { display: false },
                        ticks: { color: tokens.ink, font: chartFont },
                    },
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        ...commonTooltip,
                        callbacks: {
                            label: (ctx) => `Skor: ${ctx.parsed.x} / 100`,
                        },
                    },
                },
            },
        });
    }

    const payload = window.__DEAPU_DASHBOARD_CHARTS__;
    if (!payload) return;

    const formatId = (val) => Number(val).toFixed(1).replace('.', ',');

    // Label situs: satu baris di layar lebar, dua baris di layar sempit agar tidak terpotong.
    const labelSitus = (canvas, row, keterangan = '') => {
        const [, kode = '', host = row.short_label] = row.short_label.match(/^\[(.+?)\]\s*(.*)$/) ?? [];
        const akhir = [kode, keterangan].filter(Boolean).join(', ');
        return canvas.parentElement.clientWidth < 520 ? [host, akhir] : `${host} (${akhir})`;
    };

    // Tinggi mengikuti jumlah situs supaya batang dan labelnya tidak berdesakan.
    const aturTinggi = (canvas, jumlahBaris, perBaris) => {
        canvas.parentElement.style.height = `${jumlahBaris * perBaris + 64}px`;
    };

    const sumbuNilai = (judul) => ({
        beginAtZero: true,
        max: 100,
        border: { display: false },
        grid: { color: tokens.hairline },
        ticks: { color: tokens.midGray, font: chartFont, stepSize: 20 },
        title: { display: judul !== '', text: judul, color: tokens.midGray, font: chartFont },
    });

    const sumbuSitus = {
        border: { color: tokens.hairline },
        grid: { display: false },
        ticks: { color: tokens.ink, font: chartFont, autoSkip: false },
    };

    // 1. Grafik Batang Peringkat IPP, satu per kelompok (IPP Penuh dan IPP Teknis)
    const renderIppChart = (canvasId, rows) => {
        const ippCanvas = document.getElementById(canvasId);
        if (!ippCanvas || !Array.isArray(rows) || rows.length === 0) return;

        const tierColors = rows.map((item) => {
            if (item.tingkatan === 1) return tokens.fail;
            if (item.tingkatan === 2) return tokens.warning;
            return tokens.pass;
        });

        aturTinggi(ippCanvas, rows.length, 40);
        new Chart(ippCanvas, {
            type: 'bar',
            data: {
                // Tingkatan tertulis pada label sumbu agar tidak hanya disampaikan lewat warna (WCAG 1.4.1)
                labels: rows.map((item) => labelSitus(ippCanvas, item, `T${item.tingkatan}`)),
                datasets: [{
                    label: 'Skor IPP',
                    data: rows.map((item) => item.ipp_rounded),
                    backgroundColor: tierColors,
                    borderRadius: { topRight: 4, bottomRight: 4 },
                    borderSkipped: false,
                    maxBarThickness: 22,
                }],
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                scales: { x: sumbuNilai('Nilai IPP'), y: sumbuSitus },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        ...commonTooltip,
                        callbacks: {
                            label: (ctx) => `IPP: ${formatId(ctx.parsed.x)}`,
                        },
                    },
                },
            },
        });
    };
    renderIppChart('chart-ipp-ranking', payload.ippPenuh);
    renderIppChart('chart-ipp-ranking-teknis', payload.ippTeknis);

    // 2. Grafik Perbandingan per 4 Wilayah
    const regionCanvas = document.getElementById('chart-wilayah');
    if (regionCanvas && Array.isArray(payload.regions) && payload.regions.length > 0) {
        new Chart(regionCanvas, {
            type: 'bar',
            data: {
                labels: payload.regions.map((r) => r.kode),
                datasets: [
                    { label: 'IA', data: payload.regions.map((r) => r.ia_rounded), backgroundColor: tokens.seri1, borderRadius: 4 },
                    { label: 'IP', data: payload.regions.map((r) => r.ip_rounded), backgroundColor: makePattern(tokens.seri2, 'diagonal'), borderRadius: 4 },
                    { label: 'IU', data: payload.regions.map((r) => r.iu_rounded), backgroundColor: makePattern(tokens.seri3, 'dots'), borderRadius: 4 },
                    { label: 'IPP', data: payload.regions.map((r) => r.ipp_rounded), backgroundColor: makePattern(tokens.ink, 'cross'), borderRadius: 4 },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: {
                        border: { color: tokens.hairline },
                        grid: { display: false },
                        ticks: { color: tokens.midGray, font: chartFont },
                    },
                    y: {
                        beginAtZero: true,
                        max: 100,
                        border: { color: tokens.hairline },
                        grid: { color: tokens.hairline },
                        ticks: { color: tokens.midGray, font: chartFont },
                    },
                },
                plugins: {
                    legend: {
                        labels: {
                            color: tokens.midGray,
                            font: chartFont,
                            boxWidth: 12,
                            boxHeight: 12,
                        },
                    },
                    tooltip: {
                        ...commonTooltip,
                        callbacks: {
                            label: (ctx) => `${ctx.dataset.label}: ${formatId(ctx.parsed.y)}`,
                        },
                    },
                },
            },
        });
    }

    // 3. Grafik Perbandingan Performa Seluler vs Komputer
    const deviceCanvas = document.getElementById('chart-lighthouse-device');
    if (deviceCanvas && Array.isArray(payload.devices) && payload.devices.length > 0) {
        aturTinggi(deviceCanvas, payload.devices.length, 44);
        new Chart(deviceCanvas, {
            type: 'bar',
            data: {
                labels: payload.devices.map((d) => labelSitus(deviceCanvas, d)),
                datasets: [
                    { label: 'Seluler', data: payload.devices.map((d) => d.seluler_rounded), backgroundColor: tokens.seri1, borderRadius: 4, maxBarThickness: 14 },
                    { label: 'Komputer', data: payload.devices.map((d) => d.komputer_rounded), backgroundColor: makePattern(tokens.seri2, 'diagonal'), borderRadius: 4, maxBarThickness: 14 },
                ],
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                scales: { x: sumbuNilai('Skor Lighthouse'), y: sumbuSitus },
                plugins: {
                    legend: {
                        labels: {
                            color: tokens.midGray,
                            font: chartFont,
                            boxWidth: 12,
                            boxHeight: 12,
                        },
                    },
                    tooltip: {
                        ...commonTooltip,
                        callbacks: {
                            label: (ctx) => `${ctx.dataset.label}: ${formatId(ctx.parsed.x)}`,
                        },
                    },
                },
            },
        });
    }
});
