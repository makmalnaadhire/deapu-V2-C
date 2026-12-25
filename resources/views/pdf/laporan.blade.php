@php
    use App\Support\NumberFormatter;
    use App\Services\PriorityService;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Evaluasi DEAPU: {{ $snapshot->nama }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #13262b; line-height: 1.4; }
        h1 { font-size: 16px; margin: 0 0 4px 0; color: #0b5563; }
        h2 { font-size: 12px; margin: 16px 0 6px 0; padding-bottom: 3px; border-bottom: 1px solid #d9e3e4; color: #0b5563; }
        h3 { font-size: 11px; margin: 10px 0 4px 0; color: #13262b; }
        p { margin: 3px 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; margin-bottom: 10px; }
        th, td { border: 1px solid #b4c4c7; padding: 4px 6px; text-align: left; vertical-align: top; }
        th { background-color: #e2f0f1; font-weight: bold; }
        .num { text-align: right; }
        .center { text-align: center; }
        .summary-box { background-color: #f2f6f6; border: 1px solid #d9e3e4; padding: 8px; margin-top: 8px; }
        .page-break { page-break-before: always; }
    </style>
</head>
<body>
    <h1>Laporan Evaluasi Portal Layanan Publik DEAPU</h1>
    <p><strong>Snapshot:</strong> {{ $snapshot->nama }} | <strong>Tanggal:</strong> {{ $snapshot->created_at->format('d/m/Y H:i') }} | <strong>Dibuat Oleh:</strong> {{ $snapshot->pembuat->name }}</p>

    <div class="summary-box">
        <strong>1. Ringkasan Dasbor Evaluasi</strong><br>
        Situs Aktif: <strong>{{ $active_count }}</strong> |
        Situs Diperingkat: <strong>{{ $ranked_count }}</strong> |
        Situs Gagal Dimuat (Dikecualikan): <strong>{{ $failed_websites->count() }}</strong> |
        Rata-rata IA: <strong>{{ NumberFormatter::format($avg_ia) }}</strong> |
        Rata-rata IP: <strong>{{ NumberFormatter::format($avg_ip) }}</strong> |
        Rata-rata IU: <strong>{{ NumberFormatter::format($avg_iu) }}</strong><br>
        Distribusi Tingkatan: Tingkatan 1 (Sangat Mendesak) = <strong>{{ $tier_distribution[1] }}</strong>,
        Tingkatan 2 (Menengah) = <strong>{{ $tier_distribution[2] }}</strong>,
        Tingkatan 3 (Pemeliharaan) = <strong>{{ $tier_distribution[3] }}</strong>.
    </div>

    <h2>2A. Peringkat Kelompok A: Portal Utama (IPP Penuh, 3 Dimensi)</h2>
    <table>
        <thead>
            <tr>
                <th class="center">Peringkat</th>
                <th>Wilayah</th>
                <th>Instansi &amp; URL</th>
                <th class="num">Masalah/Hal</th>
                <th class="num">IA</th>
                <th class="num">IP</th>
                <th class="num">IU</th>
                <th class="num">IPP Penuh</th>
                <th>Tingkatan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($penuh_scores as $sc)
                <tr>
                    <td class="center">#{{ $sc->peringkat }}</td>
                    <td>{{ $sc->website->institution->region->kode }}</td>
                    <td>{{ $sc->website->institution->nama }}<br><small>{{ $sc->website->url }}</small></td>
                    <td class="num">{{ NumberFormatter::format($sc->nilai_akses_mentah) }}</td>
                    <td class="num">{{ NumberFormatter::format($sc->ia) }}</td>
                    <td class="num">{{ NumberFormatter::format($sc->ip) }}</td>
                    <td class="num">{{ NumberFormatter::format($sc->iu) }}</td>
                    <td class="num"><strong>{{ NumberFormatter::format($sc->ipp) }}</strong></td>
                    <td>T{{ $sc->tingkatan }}: {{ PriorityService::tierLabel($sc->tingkatan) }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="center">Tidak ada data Portal Utama.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>2B. Peringkat Kelompok B: Perangkat Daerah (IPP Teknis, 2 Dimensi)</h2>
    <table>
        <thead>
            <tr>
                <th class="center">Peringkat</th>
                <th>Wilayah</th>
                <th>Instansi &amp; URL</th>
                <th class="num">Masalah/Hal</th>
                <th class="num">IA</th>
                <th class="num">IP</th>
                <th class="num">IPP Teknis</th>
                <th>Tingkatan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($teknis_scores as $sc)
                <tr>
                    <td class="center">#{{ $sc->peringkat }}</td>
                    <td>{{ $sc->website->institution->region->kode }}</td>
                    <td>{{ $sc->website->institution->nama }}<br><small>{{ $sc->website->url }}</small></td>
                    <td class="num">{{ NumberFormatter::format($sc->nilai_akses_mentah) }}</td>
                    <td class="num">{{ NumberFormatter::format($sc->ia) }}</td>
                    <td class="num">{{ NumberFormatter::format($sc->ip) }}</td>
                    <td class="num"><strong>{{ NumberFormatter::format($sc->ipp) }}</strong></td>
                    <td>T{{ $sc->tingkatan }}: {{ PriorityService::tierLabel($sc->tingkatan) }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="center">Tidak ada data Perangkat Daerah.</td></tr>
            @endforelse
        </tbody>
    </table>

    @if ($failed_websites->isNotEmpty())
        <h2>2C. Daftar Situs Gagal Dimuat (Dikecualikan dari Min–Max &amp; Peringkat)</h2>
        <table>
            <thead>
                <tr>
                    <th>Wilayah</th>
                    <th>Instansi</th>
                    <th>URL Situs</th>
                    <th>Alasan Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($failed_websites as $failed)
                    <tr>
                        <td>{{ $failed->institution->region->kode }}</td>
                        <td>{{ $failed->institution->nama }}</td>
                        <td>{{ $failed->url }}</td>
                        <td>{{ $failed->alasan_status ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if ($unranked_sites !== [])
        <h2>{{ $failed_websites->isNotEmpty() ? '2D' : '2C' }}. Daftar Situs Tidak Diperingkat (Data Belum Lengkap)</h2>
        <table>
            <thead>
                <tr>
                    <th>Wilayah</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($unranked_sites as $unranked)
                    <tr>
                        <td>{{ $unranked['wilayah'] }}</td>
                        <td>{{ $unranked['pesan'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="page-break"></div>

    <h2>3. Rincian Metrik Terolah per Situs</h2>
    <table>
        <thead>
            <tr>
                <th>Wilayah</th>
                <th>Instansi</th>
                <th class="center">Hal</th>
                <th class="num">Masalah Unik</th>
                <th class="num">Seluler</th>
                <th class="num">Komputer</th>
                <th class="num">Responden</th>
                <th class="num">IPP</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($site_details as $d)
                <tr>
                    <td>{{ $d['wilayah_kode'] }}</td>
                    <td>{{ $d['instansi'] }}</td>
                    <td class="center">{{ $d['jumlah_halaman'] }}</td>
                    <td class="num">{{ $d['total_masalah_unik'] }}</td>
                    <td class="num">{{ NumberFormatter::format($d['seluler_mean']) }}</td>
                    <td class="num">{{ NumberFormatter::format($d['komputer_mean']) }}</td>
                    <td class="num">{{ $d['responden_valid'] ?? '-' }}</td>
                    <td class="num">{{ NumberFormatter::format($d['ipp']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>4. Ringkasan Simulasi Sensitivitas Bobot (Portal Utama)</h2>
    @foreach ($simulations as $sim)
        <h3>{{ $sim['label'] }}</h3>
        <table>
            <thead>
                <tr>
                    <th class="center">Peringkat Simulasi</th>
                    <th class="center">Awal</th>
                    <th class="center">Delta</th>
                    <th>Portal Utama</th>
                    <th class="num">IPP Awal</th>
                    <th class="num">IPP Simulasi</th>
                    <th>Tingkatan Simulasi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sim['rows'] as $row)
                    <tr>
                        <td class="center">#{{ $row['peringkat'] }}</td>
                        <td class="center">#{{ $row['peringkat_awal'] }}</td>
                        <td class="center">{{ $row['delta'] > 0 ? '+'.$row['delta'] : $row['delta'] }}</td>
                        <td>[{{ $row['wilayah'] }}] {{ $row['instansi'] }}</td>
                        <td class="num">{{ NumberFormatter::format($row['ipp_awal']) }}</td>
                        <td class="num"><strong>{{ NumberFormatter::format($row['ipp']) }}</strong></td>
                        <td>T{{ $row['tingkatan'] }}: {{ $row['label_tingkatan'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="center">Belum ada Portal Utama untuk disimulasikan.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endforeach
</body>
</html>
