/**
 * Modul perhitungan IPP, simulasi bobot, auto-balance 3 slider integer (0..100 step 5),
 * dan pemeringkatan Tertil di sisi klien (PRD Bagian 4.3 & 4.4).
 */

export const SLIDER_STEP = 5;
export const SLIDER_MIN = 0;
export const SLIDER_MAX = 100;

export const PRESETS = Object.freeze({
    setara: Object.freeze({
        key: 'setara',
        label: 'Setara',
        isExactEqual: true,
        weights: Object.freeze({ wA: 1 / 3, wP: 1 / 3, wU: 1 / 3 }),
        sliders: Object.freeze({ wA: 35, wP: 35, wU: 30 }),
    }),
    dominan_aksesibilitas: Object.freeze({
        key: 'dominan_aksesibilitas',
        label: 'Dominan Aksesibilitas',
        isExactEqual: false,
        weights: Object.freeze({ wA: 0.6, wP: 0.2, wU: 0.2 }),
        sliders: Object.freeze({ wA: 60, wP: 20, wU: 20 }),
    }),
    dominan_performa: Object.freeze({
        key: 'dominan_performa',
        label: 'Dominan Performa',
        isExactEqual: false,
        weights: Object.freeze({ wA: 0.2, wP: 0.6, wU: 0.2 }),
        sliders: Object.freeze({ wA: 20, wP: 60, wU: 20 }),
    }),
    dominan_usability: Object.freeze({
        key: 'dominan_usability',
        label: 'Dominan Usability',
        isExactEqual: false,
        weights: Object.freeze({ wA: 0.2, wP: 0.2, wU: 0.6 }),
        sliders: Object.freeze({ wA: 20, wP: 20, wU: 60 }),
    }),
});

const OTHER_KEYS = Object.freeze({
    wA: ['wP', 'wU'],
    wP: ['wA', 'wU'],
    wU: ['wA', 'wP'],
});

/**
 * Bulatkan 1 angka desimal HALF_UP sesuai PRD Bagian 4.3 (hanya untuk tampilan/ekspor).
 */
export function round1(value) {
    const num = Number(value);
    const rounded = Math.round((num + Number.EPSILON) * 10) / 10;
    return Object.is(rounded, -0) ? 0 : rounded;
}

/**
 * Format angka 1 desimal dengan koma Bahasa Indonesia (misal: '33,2').
 */
export function formatScore(value, nullPlaceholder = '-') {
    if (value === null || value === undefined || Number.isNaN(Number(value))) {
        return nullPlaceholder;
    }

    return round1(value).toFixed(1).replace('.', ',');
}

/**
 * Hitung IPP Penuh (3 dimensi) dalam presisi floating-point penuh (double).
 * Default bobot memakai pecahan eksak 1/3.
 */
export function calculateIPP(ia, ip, iu, wA = 1 / 3, wP = 1 / 3, wU = 1 / 3) {
    return (Number(wA) * (100 - Number(ia)))
        + (Number(wP) * (100 - Number(ip)))
        + (Number(wU) * (100 - Number(iu)));
}

/**
 * Hitung IPP Teknis (2 dimensi untuk situs disurvei = false) dalam presisi penuh.
 */
export function calculateIPPTeknis(ia, ip) {
    return (0.5 * (100 - Number(ia))) + (0.5 * (100 - Number(ip)));
}

/**
 * Bulatkan dan batasi nilai slider ke kelipatan 5 pada rentang [0, 100].
 */
export function snapToStep(value, step = SLIDER_STEP) {
    const clamped = Math.max(SLIDER_MIN, Math.min(SLIDER_MAX, Number(value) || 0));
    const snapped = Math.round(clamped / step) * step;
    return Object.is(snapped, -0) ? 0 : snapped;
}

/**
 * Konversi posisi integer slider (0..100) atau mode pecahan eksak menjadi bobot desimal (0..1).
 */
export function slidersToWeights(sliders, isExactEqual = false) {
    if (isExactEqual) {
        return { wA: 1 / 3, wP: 1 / 3, wU: 1 / 3 };
    }

    return {
        wA: Number(sliders.wA) / 100,
        wP: Number(sliders.wP) / 100,
        wU: Number(sliders.wU) / 100,
    };
}

/**
 * Auto-balance 3 slider bobot berbasis bilangan bulat 0..100 dengan langkah 5.
 * Menjaga syarat invarian: wA + wP + wU === 100.
 */
export function rebalanceSliders(currentSliders, changedKey, rawNewValue) {
    if (!Object.prototype.hasOwnProperty.call(OTHER_KEYS, changedKey)) {
        throw new Error(`Kunci slider tidak dikenal: ${changedKey}`);
    }

    const [other1, other2] = OTHER_KEYS[changedKey];

    const state = {
        wA: snapToStep(currentSliders.wA),
        wP: snapToStep(currentSliders.wP),
        wU: snapToStep(currentSliders.wU),
    };

    const targetValue = snapToStep(rawNewValue);
    state[changedKey] = targetValue;

    const requiredOthersSum = SLIDER_MAX - targetValue;
    let currentOthersSum = state[other1] + state[other2];
    let diff = currentOthersSum - requiredOthersSum; // > 0 berarti harus dikurangi dari other1/other2

    while (diff > 0) {
        // Kurangi 5 dari slider lain yang nilainya lebih besar (bergantian bila seri)
        if (state[other1] >= state[other2] && state[other1] >= SLIDER_STEP) {
            state[other1] -= SLIDER_STEP;
        } else if (state[other2] >= SLIDER_STEP) {
            state[other2] -= SLIDER_STEP;
        } else {
            break;
        }
        diff -= SLIDER_STEP;
    }

    while (diff < 0) {
        // Tambah 5 ke slider lain yang nilainya lebih kecil (bergantian bila seri)
        if (state[other1] <= state[other2] && state[other1] <= SLIDER_MAX - SLIDER_STEP) {
            state[other1] += SLIDER_STEP;
        } else if (state[other2] <= SLIDER_MAX - SLIDER_STEP) {
            state[other2] += SLIDER_STEP;
        } else {
            break;
        }
        diff += SLIDER_STEP;
    }

    return state;
}

/**
 * Klasifikasi Tingkatan Prioritas menggunakan metode Tertil (identik dengan PriorityService.php).
 */
export function determineTier(rank, total) {
    if (total < 1 || rank < 1 || rank > total) {
        throw new Error(`Peringkat (${rank}) atau total (${total}) tidak valid.`);
    }

    const tier1Cutoff = Math.ceil(total / 3);
    const tier2Cutoff = Math.ceil((2 * total) / 3);

    if (rank <= tier1Cutoff) {
        return 1;
    }
    if (rank <= tier2Cutoff) {
        return 2;
    }
    return 3;
}

export function tierLabel(tier) {
    if (tier === 1) return 'Sangat Mendesak';
    if (tier === 2) return 'Menengah';
    if (tier === 3) return 'Pemeliharaan';
    return 'Tidak Diketahui';
}

/**
 * Hitung ulang IPP, peringkat baru, tingkatan Tertil, dan delta peringkat
 * (Δ = peringkat_awal - peringkat_simulasi) untuk satu kelompok situs.
 */
export function simulateGroup(sites, weights = { wA: 1 / 3, wP: 1 / 3, wU: 1 / 3 }) {
    if (!Array.isArray(sites) || sites.length === 0) {
        return [];
    }

    const computed = sites.map((site) => {
        const disurvei = Boolean(site.disurvei);
        const ippSimulasi = disurvei
            ? calculateIPP(site.ia, site.ip, site.iu, weights.wA, weights.wP, weights.wU)
            : calculateIPPTeknis(site.ia, site.ip);

        return {
            ...site,
            ipp_simulasi: ippSimulasi,
            ipp_simulasi_formatted: formatScore(ippSimulasi),
        };
    });

    computed.sort((a, b) => {
        if (b.ipp_simulasi !== a.ipp_simulasi) {
            return b.ipp_simulasi - a.ipp_simulasi;
        }
        return (Number(a.website_id) || 0) - (Number(b.website_id) || 0);
    });

    const total = computed.length;

    return computed.map((site, idx) => {
        const peringkatSimulasi = idx + 1;
        const tingkatanSimulasi = determineTier(peringkatSimulasi, total);
        const peringkatAwal = Number(site.peringkat_awal ?? site.peringkat ?? peringkatSimulasi);

        return {
            ...site,
            peringkat_simulasi: peringkatSimulasi,
            tingkatan_simulasi: tingkatanSimulasi,
            label_tingkatan_simulasi: tierLabel(tingkatanSimulasi),
            delta_peringkat: peringkatAwal - peringkatSimulasi,
        };
    });
}
