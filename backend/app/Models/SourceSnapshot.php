<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SourceSnapshot extends Model
{
    use HasFactory;

    protected $table = 'source_snapshots';

    protected $guarded = ['id'];
}
