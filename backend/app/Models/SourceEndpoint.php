<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SourceEndpoint extends Model
{
    use HasFactory;

    protected $table = 'source_endpoints';

    protected $guarded = ['id'];
}
