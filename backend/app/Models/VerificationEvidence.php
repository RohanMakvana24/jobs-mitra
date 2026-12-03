<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VerificationEvidence extends Model
{
    use HasFactory;

    protected $table = 'verification_evidence';

    protected $guarded = ['id'];
}
