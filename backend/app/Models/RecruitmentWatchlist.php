<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RecruitmentWatchlist extends Model
{
    use HasFactory;

    protected $table = 'recruitment_watchlists';

    protected $guarded = ['id'];
}
