<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Source extends Model
{
    use HasFactory;

    protected $table = 'sources';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['languages' => 'array', 'is_enabled' => 'boolean', 'config_version' => 'integer'];
    }

    public function endpoints(): HasMany
    {
        return $this->hasMany(SourceEndpoint::class);
    }

    public function recruitments(): BelongsToMany
    {
        return $this->belongsToMany(Recruitment::class, 'recruitment_source_links')->withPivot(['source_url', 'external_identifier']);
    }
}
