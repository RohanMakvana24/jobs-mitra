<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RecruitmentPostLocation extends Model
{
    use HasFactory;

    protected $table = 'recruitment_post_locations';

    protected $guarded = ['id'];
}
