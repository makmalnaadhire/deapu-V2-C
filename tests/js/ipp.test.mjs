import test from 'node:test';
import assert from 'node:assert/strict';
import {
    PRESETS,
    SLIDER_STEP,
    calculateIPP,
    calculateIPPTeknis,
    determineTier,
    formatScore,
    rebalanceSliders,
    round1,
    simulateGroup,
    slidersToWeights,
} from '../../resources/js/ipp.js';

test('Skenario 6: IPP bobot setara pecahan eksak 1/3 identik dengan IndexCalculator.php (33,2)', () => {
    const ipp = calculateIPP(66.6666667, 70.0, 63.75);
    assert.ok(Math.abs(ipp - 33.19444443333333) < 1e-12);
    assert.equal(round1(ipp), 33.2);
    assert.equal(formatScore(ipp), '33,2');

    // Mode preset setara juga memakai pecahan eksak 1/3
    const equalWeights = slidersToWeights(PRESETS.setara.sliders, PRESETS.setara.isExactEqual);
    const ippFromPreset = calculateIPP(
        66.6666667,
        70.0,
        63.75,
        equalWeights.wA,
        equalWeights.wP,
        equalWeights.wU
    );
    assert.equal(round1(ippFromPreset), 33.2);
    assert.equal(formatScore(ippFromPreset), '33,2');
});

test('Skenario 7: IPP Teknis identik dengan IndexCalculator.php (31,7)', () => {
    const ippTeknis = calculateIPPTeknis(66.6666667, 70.0);
    assert.ok(Math.abs(ippTeknis - 31.66666665) < 1e-12);
    assert.equal(round1(ippTeknis), 31.7);
    assert.equal(formatScore(ippTeknis), '31,7');
});

test('Skenario 8: Simulasi bobot 0.2 / 0.6 / 0.2 identik dengan IndexCalculator.php (31,9)', () => {
    const ipp = calculateIPP(66.6666667, 70.0, 63.75, 0.2, 0.6, 0.2);
    assert.ok(Math.abs(ipp - 31.91666666) < 1e-12);
    assert.equal(round1(ipp), 31.9);
    assert.equal(formatScore(ipp), '31,9');

    // Melalui preset Dominan Performa & slider integer 20/60/20
    const weights = slidersToWeights(PRESETS.dominan_performa.sliders, false);
    const ippFromSlider = calculateIPP(66.6666667, 70.0, 63.75, weights.wA, weights.wP, weights.wU);
    assert.equal(round1(ippFromSlider), 31.9);
    assert.equal(formatScore(ippFromSlider), '31,9');
});

test('Auto-balance 3 slider menjaga invarian jumlah 100, batas [0, 100], dan kelipatan 5 di semua kombinasi', () => {
    const startingStates = [
        { wA: 35, wP: 35, wU: 30 },
        { wA: 60, wP: 20, wU: 20 },
        { wA: 100, wP: 0, wU: 0 },
        { wA: 0, wP: 100, wU: 0 },
        { wA: 50, wP: 50, wU: 0 },
    ];

    const keys = ['wA', 'wP', 'wU'];

    for (const initial of startingStates) {
        for (const key of keys) {
            for (let target = -10; target <= 110; target += 5) {
                const next = rebalanceSliders(initial, key, target);
                const expectedClamped = Math.max(0, Math.min(100, target));

                assert.equal(next[key], expectedClamped);
                assert.equal(next.wA + next.wP + next.wU, 100);

                for (const k of keys) {
                    assert.ok(next[k] >= 0 && next[k] <= 100);
                    assert.equal(next[k] % SLIDER_STEP, 0);
                }
            }
        }
    }
});

test('Simulasi pemeringkatan menghitung peringkat baru, Tertil, dan delta peringkat (awal - simulasi)', () => {
    const sites = [
        { website_id: 1, disurvei: true, ia: 40.0, ip: 90.0, iu: 80.0, peringkat_awal: 1 },
        { website_id: 2, disurvei: true, ia: 85.0, ip: 35.0, iu: 80.0, peringkat_awal: 2 },
        { website_id: 3, disurvei: true, ia: 90.0, ip: 90.0, iu: 90.0, peringkat_awal: 3 },
    ];

    // Saat bobot Dominan Performa (0.2 / 0.6 / 0.2), situs #2 (IP rendah = 35) naik ke peringkat 1
    const simulated = simulateGroup(sites, PRESETS.dominan_performa.weights);

    assert.equal(simulated[0].website_id, 2);
    assert.equal(simulated[0].peringkat_simulasi, 1);
    assert.equal(simulated[0].tingkatan_simulasi, 1);
    assert.equal(simulated[0].delta_peringkat, 1); // naik dari 2 ke 1 -> Δ = 2 - 1 = +1

    assert.equal(simulated[1].website_id, 1);
    assert.equal(simulated[1].peringkat_simulasi, 2);
    assert.equal(simulated[1].tingkatan_simulasi, 2);
    assert.equal(simulated[1].delta_peringkat, -1); // turun dari 1 ke 2 -> Δ = 1 - 2 = -1

    assert.equal(simulated[2].website_id, 3);
    assert.equal(simulated[2].peringkat_simulasi, 3);
    assert.equal(simulated[2].tingkatan_simulasi, 3);
    assert.equal(simulated[2].delta_peringkat, 0);

    assert.deepEqual(
        [1, 2, 3, 4].map((r) => determineTier(r, 4)),
        [1, 1, 2, 3]
    );
});
