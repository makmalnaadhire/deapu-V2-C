<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Website extends Model
{
    use HasFactory;

    protected $fillable = [
        'institution_id',
        'url',
        'jenis',
        'disurvei',
        'survey_token',
        'status',
        'alasan_status',
        'tanggal_cek',
    ];

    protected function casts(): array
    {
        return [
            'disurvei' => 'boolean',
            'tanggal_cek' => 'date',
        ];
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function pages(): HasMany
    {
        return $this->hasMany(Page::class)->orderBy('urutan');
    }

    public function surveyResponses(): HasMany
    {
        return $this->hasMany(SurveyResponse::class);
    }

    public function websiteScores(): HasMany
    {
        return $this->hasMany(WebsiteScore::class);
    }
}
