<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Recruitment extends Model
{
    use HasFactory;

    protected $table = 'recruitments';

    protected $guarded = ['id', 'public_id'];

    protected function casts(): array
    {
        return ['official_publication_date' => 'date', 'application_start_date' => 'date', 'application_deadline' => 'date', 'first_discovered_at' => 'datetime', 'last_discovered_at' => 'datetime', 'first_published_at' => 'datetime', 'archived_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(function (self $record) {
            $record->public_id = (string) Str::ulid();
        });
        static::updating(function (self $record) {
            if ($record->isDirty('public_id') || $record->isDirty('slug')) {
                throw new \LogicException('Recruitment public identity is immutable');
            }
        });
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function posts(): HasMany
    {
        return $this->hasMany(RecruitmentPost::class);
    }

    public function importantDates(): HasMany
    {
        return $this->hasMany(RecruitmentImportantDate::class);
    }

    public function updates(): HasMany
    {
        return $this->hasMany(RecruitmentUpdate::class);
    }

    public function timelineEvents(): HasMany
    {
        return $this->hasMany(RecruitmentTimelineEvent::class);
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(RecruitmentRevision::class);
    }

    public function examStages(): HasMany
    {
        return $this->hasMany(RecruitmentExamStage::class);
    }

    public function documents(): BelongsToMany
    {
        return $this->belongsToMany(Document::class, 'recruitment_documents');
    }

    public function sources(): BelongsToMany
    {
        return $this->belongsToMany(Source::class, 'recruitment_source_links')->withPivot(['external_identifier', 'source_url', 'source_url_hash']);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('publication_status', 'published');
    }

    public function scopeVerified(Builder $query): Builder
    {
        return $query->where('verification_status', 'verified');
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('lifecycle_status', 'upcoming');
    }

    public function scopeOpenApplications(Builder $query): Builder
    {
        return $query->where('lifecycle_status', 'applications_open');
    }

    public function scopeClosingSoon(Builder $query, int $days = 7): Builder
    {
        return $query->openApplications()->whereBetween('application_deadline', [now()->toDateString(), now()->addDays($days)->toDateString()]);
    }

    public function scopeArchived(Builder $query): Builder
    {
        return $query->whereNotNull('archived_at');
    }

    public function scopeInYear(Builder $query, int $year): Builder
    {
        return $query->where('recruitment_year', $year);
    }

    public function scopeForOrganization(Builder $query, int $id): Builder
    {
        return $query->where('organization_id', $id);
    }
}
