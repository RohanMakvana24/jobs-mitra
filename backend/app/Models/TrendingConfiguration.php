<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TrendingConfiguration extends Model
{
    use HasFactory;

    protected $table = 'trending_configurations';

    protected $guarded = ['id'];
}
