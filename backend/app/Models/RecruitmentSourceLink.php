<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RecruitmentSourceLink extends Model
{
    use HasFactory;

    protected $table = 'recruitment_source_links';

    protected $guarded = ['id'];
}
