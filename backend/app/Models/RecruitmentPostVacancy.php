<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RecruitmentPostVacancy extends Model
{
    use HasFactory;

    protected $table = 'recruitment_post_vacancies';

    protected $guarded = ['id'];
}
