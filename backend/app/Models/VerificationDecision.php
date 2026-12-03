<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VerificationDecision extends Model
{
    use HasFactory;

    protected $table = 'verification_decisions';

    protected $guarded = ['id'];
}
