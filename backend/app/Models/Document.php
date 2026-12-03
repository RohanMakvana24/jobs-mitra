<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Document extends Model
{
    use HasFactory;

    protected $table = 'documents';

    protected $guarded = ['id'];

    public function versions(): HasMany
    {
        return $this->hasMany(DocumentVersion::class);
    }

    public function recruitments(): BelongsToMany
    {
        return $this->belongsToMany(Recruitment::class, 'recruitment_documents');
    }
}
