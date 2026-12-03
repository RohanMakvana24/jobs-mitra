<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RecruitmentExamStage extends Model
{
    use HasFactory;

    protected $table = 'recruitment_exam_stages';

    protected $guarded = ['id'];

    public function schedules(): HasMany
    {
        return $this->hasMany(ExamSchedule::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(RecruitmentResult::class);
    }
}
