<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CrawlRun extends Model
{
    use HasFactory;

    protected $table = 'crawl_runs';

    protected $guarded = ['id'];
}
