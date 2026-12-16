import './bootstrap';

import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import * as DeapuIpp from './ipp';

window.Alpine = Alpine;
window.DeapuIpp = DeapuIpp;

// Komponen Alpine.js untuk halaman Simulasi Bobot (/simulasi)
Alpine.data('deapuSimulation', (initialSites = []) => ({
    initialSites,
    activePreset: 'setara',
    isExactEqual: true,
    sliders: { ...DeapuIpp.PRESETS.setara.sliders },
    rows: [],

    init() {
        this.recalculate();
    },

    applyPreset(presetKey) {
        const preset = DeapuIpp.PRESETS[presetKey];
        if (!preset) return;

        this.activePreset = preset.key;
        this.isExactEqual = preset.isExactEqual;
        this.sliders = { ...preset.sliders };
        this.recalculate();
    },

    onSlide(key, rawValue) {
        this.activePreset = 'kustom';
        this.isExactEqual = false;
        this.sliders = DeapuIpp.rebalanceSliders(this.sliders, key, Number(rawValue));
        this.recalculate();
    },

    recalculate() {
        const weights = DeapuIpp.slidersToWeights(this.sliders, this.isExactEqual);
        this.rows = DeapuIpp.simulateGroup(this.initialSites, weights);
    },

    format(val) {
        return DeapuIpp.formatScore(val);
    },

    tierClass(tier) {
        if (tier === 1) return 'bg-red-100 text-red-900 border-red-300';
        if (tier === 2) return 'bg-amber-100 text-amber-950 border-amber-300';
        return 'bg-emerald-100 text-emerald-900 border-emerald-300';
    },
}));

Alpine.start();

// Inisialisasi 3 grafik Chart.js pada halaman Dasbor Komparatif (/dashboard)
document.addEventListener('DOMContentLoaded', () => {
    const payload = window.__DEAPU_DASHBOARD_CHARTS__;
    if (!payload) return;

    const formatId = (val) => Number(val).toFixed(1).replace('.', ',');

    // 1. Grafik Batang Peringkat IPP
    const ippCanvas = document.getElementById('chart-ipp-ranking');
    if (ippCanvas && Array.isArray(payload.ipp) && payload.ipp.length > 0) {
        const tierColors = payload.ipp.map((item) => {
            if (item.tingkatan === 1) return '#b91c1c'; // Merah tua (kontras tinggi)
            if (item.tingkatan === 2) return '#b45309'; // Kuning/amber tua
            return '#047857';                           // Hijau tua
        });

        new Chart(ippCanvas, {
            type: 'bar',
            data: {
                labels: payload.ipp.map((item) => item.short_label),
                datasets: [{
                    label: 'Skor IPP',
                    data: payload.ipp.map((item) => item.ipp_rounded),
                    backgroundColor: tierColors,
                    borderRadius: 4,
                }],
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: { beginAtZero: true, max: 100, title: { display: true, text: 'Nilai IPP (0–100)' } },
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => `IPP: ${formatId(ctx.parsed.x)}`,
                        },
                    },
                },
            },
        });
    }

    // 2. Grafik Perbandingan per 4 Wilayah
    const regionCanvas = document.getElementById('chart-wilayah');
    if (regionCanvas && Array.isArray(payload.regions) && payload.regions.length > 0) {
        new Chart(regionCanvas, {
            type: 'bar',
            data: {
                labels: payload.regions.map((r) => r.kode),
                datasets: [
                    { label: 'IA', data: payload.regions.map((r) => r.ia_rounded), backgroundColor: '#1d4ed8' },
                    { label: 'IP', data: payload.regions.map((r) => r.ip_rounded), backgroundColor: '#0f766e' },
                    { label: 'IU', data: payload.regions.map((r) => r.iu_rounded), backgroundColor: '#7c3aed' },
                    { label: 'IPP', data: payload.regions.map((r) => r.ipp_rounded), backgroundColor: '#b91c1c' },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, max: 100 },
                },
                plugins: {
                    tooltip: {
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
        new Chart(deviceCanvas, {
            type: 'bar',
            data: {
                labels: payload.devices.map((d) => d.short_label),
                datasets: [
                    { label: 'Seluler', data: payload.devices.map((d) => d.seluler_rounded), backgroundColor: '#1e40af' },
                    { label: 'Komputer', data: payload.devices.map((d) => d.komputer_rounded), backgroundColor: '#047857' },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, max: 100 },
                },
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: (ctx) => `${ctx.dataset.label}: ${formatId(ctx.parsed.y)}`,
                        },
                    },
                },
            },
        });
    }
});
