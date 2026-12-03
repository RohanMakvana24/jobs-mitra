<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RecruitmentImportantDate extends Model
{
    use HasFactory;

    protected $table = 'recruitment_important_dates';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date', 'start_at' => 'datetime', 'end_at' => 'datetime'];
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(RecruitmentDateRevision::class);
    }
}
