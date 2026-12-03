<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QualificationAlias extends Model
{
    use HasFactory;

    protected $table = 'qualification_aliases';

    protected $guarded = ['id'];
}
