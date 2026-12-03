<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VerificationConflict extends Model
{
    use HasFactory;

    protected $table = 'verification_conflicts';

    protected $guarded = ['id'];
}
