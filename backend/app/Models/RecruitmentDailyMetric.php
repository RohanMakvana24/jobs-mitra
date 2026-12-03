<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RecruitmentDailyMetric extends Model
{
    use HasFactory;

    protected $table = 'recruitment_daily_metrics';

    protected $guarded = ['id'];
}
