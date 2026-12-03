<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RecruitmentTimelineEvent extends Model
{
    use HasFactory;

    protected $table = 'recruitment_timeline_events';

    protected $guarded = ['id'];
}
