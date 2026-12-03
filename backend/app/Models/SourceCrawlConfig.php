<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SourceCrawlConfig extends Model
{
    use HasFactory;

    protected $table = 'source_crawl_configs';

    protected $guarded = ['id'];
}
