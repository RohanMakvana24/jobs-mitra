<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExtractionJob extends Model
{
    use HasFactory;

    protected $table = 'extraction_jobs';

    protected $guarded = ['id'];
}
