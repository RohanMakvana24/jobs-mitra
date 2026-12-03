<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RecruitmentStatusHistory extends Model
{
    use HasFactory;

    protected $table = 'recruitment_status_history';

    protected $guarded = ['id'];
}
