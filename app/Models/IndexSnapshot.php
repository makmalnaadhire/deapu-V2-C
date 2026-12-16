<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IndexSnapshot extends Model
{
    use HasFactory;

    protected $fillable = [
        'nama',
        'w_a',
        'w_p',
        'w_u',
        'catatan_peringatan',
        'dibuat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'w_a' => 'float',
            'w_p' => 'float',
            'w_u' => 'float',
            'catatan_peringatan' => 'array',
        ];
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function websiteScores(): HasMany
    {
        return $this->hasMany(WebsiteScore::class, 'snapshot_id');
    }
}
