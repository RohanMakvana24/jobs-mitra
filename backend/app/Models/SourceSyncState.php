<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SourceSyncState extends Model
{
    use HasFactory;

    protected $table = 'source_sync_states';

    protected $guarded = ['id'];
}
