<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QualificationSpecialization extends Model
{
    use HasFactory;

    protected $table = 'qualification_specializations';

    protected $guarded = ['id'];
}
