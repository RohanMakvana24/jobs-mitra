<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RecruitmentDateRevision extends Model
{
    use HasFactory;

    protected $table = 'recruitment_date_revisions';

    protected $guarded = ['id'];
}
