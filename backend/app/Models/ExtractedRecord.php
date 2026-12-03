<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExtractedRecord extends Model
{
    use HasFactory;

    protected $table = 'extracted_records';

    protected $guarded = ['id'];
}
