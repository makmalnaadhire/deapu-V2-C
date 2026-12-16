<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RawFinding extends Model
{
    use HasFactory;

    protected $fillable = [
        'audit_import_id',
        'page_id',
        'alat',
        'rule_id',
        'kriteria_wcag',
        'level',
        'dampak',
        'selector',
        'selector_norm',
        'tipe',
        'deskripsi',
        'is_counted',
        'unique_issue_id',
    ];

    protected function casts(): array
    {
        return [
            'is_counted' => 'boolean',
        ];
    }

    public function auditImport(): BelongsTo
    {
        return $this->belongsTo(AuditImport::class);
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    public function uniqueIssue(): BelongsTo
    {
        return $this->belongsTo(UniqueIssue::class);
    }
}
