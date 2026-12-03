<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RecruitmentPost extends Model
{
    use HasFactory;

    protected $table = 'recruitment_posts';

    protected $guarded = ['id'];

    public function recruitment(): BelongsTo
    {
        return $this->belongsTo(Recruitment::class);
    }

    public function vacancies(): HasMany
    {
        return $this->hasMany(RecruitmentPostVacancy::class);
    }

    public function qualifications(): HasMany
    {
        return $this->hasMany(RecruitmentPostQualification::class);
    }
}
