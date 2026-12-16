<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SurveyAnswer extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'survey_response_id',
        'instrumen',
        'nomor_butir',
        'nilai',
    ];

    protected function casts(): array
    {
        return [
            'nomor_butir' => 'integer',
            'nilai' => 'integer',
        ];
    }

    public function surveyResponse(): BelongsTo
    {
        return $this->belongsTo(SurveyResponse::class);
    }
}
