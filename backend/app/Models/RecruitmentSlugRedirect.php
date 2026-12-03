<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RecruitmentSlugRedirect extends Model
{
    use HasFactory;

    protected $table = 'recruitment_slug_redirects';

    protected $guarded = ['id'];
}
