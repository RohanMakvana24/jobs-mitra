<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RecruitmentAgeRelaxation extends Model
{
    use HasFactory;

    protected $table = 'recruitment_age_relaxations';

    protected $guarded = ['id'];
}
