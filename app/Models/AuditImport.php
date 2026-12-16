<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AuditImport extends Model
{
    use HasFactory;

    protected $fillable = [
        'alat',
        'nama_berkas',
        'jumlah_valid',
        'jumlah_ditolak',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_valid' => 'integer',
            'jumlah_ditolak' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function rawFindings(): HasMany
    {
        return $this->hasMany(RawFinding::class);
    }
}
