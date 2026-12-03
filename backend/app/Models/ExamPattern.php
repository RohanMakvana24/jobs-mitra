<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExamPattern extends Model
{
    use HasFactory;

    protected $table = 'exam_patterns';

    protected $guarded = ['id'];
}
