<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExtractionValidationError extends Model
{
    use HasFactory;

    protected $table = 'extraction_validation_errors';

    protected $guarded = ['id'];
}
