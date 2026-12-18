<?php

namespace App\Models;

use App\Services\UrlNormalizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class PublicScan extends Model
{
    public const STRATEGY_MOBILE = 'mobile';

    public const STRATEGY_DESKTOP = 'desktop';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'uuid',
        'url',
        'normalized_url',
        'strategy',
        'status',
        'performance_score',
        'accessibility_score',
        'best_practices_score',
        'seo_score',
        'metrics_json',
        'audits_json',
        'error_message',
        'user_id',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $scan): void {
            if (empty($scan->uuid)) {
                $scan->uuid = (string) Str::uuid();
            }

            if (empty($scan->normalized_url) && ! empty($scan->url)) {
                $scan->normalized_url = app(UrlNormalizer::class)->normalize((string) $scan->url, false);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'performance_score' => 'integer',
            'accessibility_score' => 'integer',
            'best_practices_score' => 'integer',
            'seo_score' => 'integer',
            'metrics_json' => 'array',
            'audits_json' => 'array',
        ];
    }

    public function getScannedAtAttribute(): ?Carbon
    {
        return $this->created_at;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }
}
