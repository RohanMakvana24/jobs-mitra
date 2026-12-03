<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RecruitmentDuplicateCandidate extends Model
{
    use HasFactory;

    protected $table = 'recruitment_duplicate_candidates';

    protected $guarded = ['id'];
}
