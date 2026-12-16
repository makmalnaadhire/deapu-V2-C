<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UniqueIssue extends Model
{
    use HasFactory;

    protected $fillable = [
        'page_id',
        'kriteria_wcag',
        'selector_norm',
        'terdeteksi_axe',
        'terdeteksi_wave',
        'terdeteksi_equal_access',
    ];

    protected function casts(): array
    {
        return [
            'terdeteksi_axe' => 'boolean',
            'terdeteksi_wave' => 'boolean',
            'terdeteksi_equal_access' => 'boolean',
        ];
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    public function rawFindings(): HasMany
    {
        return $this->hasMany(RawFinding::class);
    }

    public function manualVerifications(): HasMany
    {
        return $this->hasMany(ManualVerification::class);
    }
}
