<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BlogRevision extends Model
{
    use HasFactory;

    protected $table = 'blog_revisions';

    protected $guarded = ['id'];
}
