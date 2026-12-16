<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ManualVerification extends Model
{
    use HasFactory;

    protected $fillable = [
        'unique_issue_id',
        'alat_sampel',
        'hasil',
        'catatan',
        'user_id',
        'seed',
    ];

    protected function casts(): array
    {
        return [
            'seed' => 'integer',
        ];
    }

    public function uniqueIssue(): BelongsTo
    {
        return $this->belongsTo(UniqueIssue::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
