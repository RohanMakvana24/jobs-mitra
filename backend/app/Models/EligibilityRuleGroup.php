<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EligibilityRuleGroup extends Model
{
    use HasFactory;

    protected $table = 'eligibility_rule_groups';

    protected $guarded = ['id'];
}
