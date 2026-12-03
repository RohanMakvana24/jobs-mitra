<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RecruitmentExperienceRequirement extends Model
{
    use HasFactory;

    protected $table = 'recruitment_experience_requirements';

    protected $guarded = ['id'];
}
