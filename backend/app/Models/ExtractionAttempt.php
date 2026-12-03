<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExtractionAttempt extends Model
{
    use HasFactory;

    protected $table = 'extraction_attempts';

    protected $guarded = ['id'];
}
