<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LighthouseRun extends Model
{
    use HasFactory;

    protected $fillable = [
        'page_id',
        'perangkat',
        'percobaan',
        'skor',
        'fcp_s',
        'lcp_s',
        'tbt_ms',
        'cls',
        'versi',
        'tanggal_uji',
    ];

    protected function casts(): array
    {
        return [
            'percobaan' => 'integer',
            'skor' => 'float',
            'fcp_s' => 'float',
            'lcp_s' => 'float',
            'tbt_ms' => 'float',
            'cls' => 'float',
            'tanggal_uji' => 'date',
        ];
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }
}
