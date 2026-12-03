<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CrawlError extends Model
{
    use HasFactory;

    protected $table = 'crawl_errors';

    protected $guarded = ['id'];
}
