<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PublishingJob extends Model
{
    use HasFactory;

    protected $table = 'publishing_jobs';

    protected $guarded = ['id'];
}
