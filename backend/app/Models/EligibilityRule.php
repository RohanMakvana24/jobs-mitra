<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EligibilityRule extends Model
{
    use HasFactory;

    protected $table = 'eligibility_rules';

    protected $guarded = ['id'];
}
