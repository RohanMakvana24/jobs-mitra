<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RecruitmentTrendingScore extends Model
{
    use HasFactory;

    protected $table = 'recruitment_trending_scores';

    protected $guarded = ['id'];
}
