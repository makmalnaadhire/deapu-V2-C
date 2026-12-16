<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Region extends Model
{
    use HasFactory;

    protected $fillable = [
        'kode',
        'nama',
    ];

    public function institutions(): HasMany
    {
        return $this->hasMany(Institution::class);
    }

    public function websites(): HasManyThrough
    {
        return $this->hasManyThrough(Website::class, Institution::class);
    }
}
