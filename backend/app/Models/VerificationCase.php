<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VerificationCase extends Model
{
    use HasFactory;

    protected $table = 'verification_cases';

    protected $guarded = ['id'];
}
