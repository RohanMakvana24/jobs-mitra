<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DocumentSourceLink extends Model
{
    use HasFactory;

    protected $table = 'document_source_links';

    protected $guarded = ['id'];
}
