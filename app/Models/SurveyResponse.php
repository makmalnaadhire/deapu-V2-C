<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SurveyResponse extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'website_id',
        'sumber',
        'perangkat',
        'tugas1',
        'tugas2',
        'tugas3',
        'is_valid',
        'alasan_tidak_valid',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'tugas1' => 'boolean',
            'tugas2' => 'boolean',
            'tugas3' => 'boolean',
            'is_valid' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function website(): BelongsTo
    {
        return $this->belongsTo(Website::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(SurveyAnswer::class);
    }
}
