<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RecruitmentApplicationFee extends Model
{
    use HasFactory;

    protected $table = 'recruitment_application_fees';

    protected $guarded = ['id'];
}
