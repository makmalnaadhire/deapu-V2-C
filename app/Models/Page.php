<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Page extends Model
{
    use HasFactory;

    protected $fillable = [
        'website_id',
        'url',
        'url_norm',
        'tipe',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
        ];
    }

    public function website(): BelongsTo
    {
        return $this->belongsTo(Website::class);
    }

    public function rawFindings(): HasMany
    {
        return $this->hasMany(RawFinding::class);
    }

    public function uniqueIssues(): HasMany
    {
        return $this->hasMany(UniqueIssue::class);
    }

    public function lighthouseRuns(): HasMany
    {
        return $this->hasMany(LighthouseRun::class);
    }
}
