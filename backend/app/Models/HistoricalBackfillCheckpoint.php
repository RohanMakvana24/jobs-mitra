<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HistoricalBackfillCheckpoint extends Model
{
    use HasFactory;

    protected $table = 'historical_backfill_checkpoints';

    protected $guarded = ['id'];
}
