<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IngestionEvent extends Model
{
    use HasFactory;

    protected $table = 'ingestion_events';

    protected $guarded = ['id'];
}
