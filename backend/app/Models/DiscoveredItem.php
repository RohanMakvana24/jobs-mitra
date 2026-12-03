<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DiscoveredItem extends Model
{
    use HasFactory;

    protected $table = 'discovered_items';

    protected $guarded = ['id'];
}
