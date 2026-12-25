<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WebsiteScore extends Model
{
    use HasFactory;

    protected $fillable = [
        'snapshot_id',
        'website_id',
        'nilai_akses_mentah',
        'ia',
        'ip',
        'iu',
        'ipp',
        'jenis_ipp',
        'peringkat',
        'tingkatan',
    ];

    protected function casts(): array
    {
        return [
            'nilai_akses_mentah' => 'float',
            'ia' => 'float',
            'ip' => 'float',
            'iu' => 'float',
            'ipp' => 'float',
            'peringkat' => 'integer',
            'tingkatan' => 'integer',
        ];
    }

    /**
     * Hanya situs yang benar-benar diperingkat. Snapshot lama masih menyimpan baris
     * berperingkat null untuk situs gagal dimuat atau berdata belum lengkap; baris itu
     * tidak boleh ikut rata-rata, grafik, laporan peringkat, maupun uji statistik.
     *
     * @param  Builder<WebsiteScore>  $query
     */
    public function scopeHanyaDiperingkat(Builder $query): void
    {
        $query->whereNotNull('peringkat');
    }

    public function snapshot(): BelongsTo
    {
        return $this->belongsTo(IndexSnapshot::class, 'snapshot_id');
    }

    public function website(): BelongsTo
    {
        return $this->belongsTo(Website::class);
    }
}
