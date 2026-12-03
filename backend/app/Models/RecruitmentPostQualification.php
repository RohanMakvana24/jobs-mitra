<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RecruitmentPostQualification extends Model
{
    use HasFactory;

    protected $table = 'recruitment_post_qualifications';

    protected $guarded = ['id'];
}
