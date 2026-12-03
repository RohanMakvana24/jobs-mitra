<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RecruitmentResult extends Model
{
    use HasFactory;

    protected $table = 'recruitment_results';

    protected $guarded = ['id'];
}
