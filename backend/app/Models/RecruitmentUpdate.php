<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecruitmentUpdate extends Model
{
    use HasFactory;

    protected $table = 'recruitment_updates';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['changes' => 'array', 'official_publication_date' => 'date', 'effective_date' => 'date', 'verified_at' => 'datetime', 'published_at' => 'datetime'];
    }

    public function recruitment(): BelongsTo
    {
        return $this->belongsTo(Recruitment::class);
    }

    public function scopeLatestVerified(Builder $query): Builder
    {
        return $query->where('verification_status', 'verified')->latest('verified_at');
    }
}
