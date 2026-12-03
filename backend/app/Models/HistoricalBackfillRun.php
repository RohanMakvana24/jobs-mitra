<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HistoricalBackfillRun extends Model
{
    use HasFactory;

    protected $table = 'historical_backfill_runs';

    protected $guarded = ['id'];
}
