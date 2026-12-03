<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentApplicationStatusHistory extends Model
{
    use HasFactory;

    protected $table = 'student_application_status_history';

    protected $guarded = ['id'];
}
