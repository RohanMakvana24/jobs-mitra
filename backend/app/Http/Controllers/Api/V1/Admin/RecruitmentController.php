<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Models\Recruitment;
use App\Support\AdminAudit;
use App\Support\Publishing\PublishUpdate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RecruitmentController extends ManagementController
{
    public function index(Request $request)
    {
        $input = $request->validate([
            'q' => 'nullable|string|max:100',
            'year' => 'nullable|integer|between:1900,2100',
            'view' => 'nullable|in:latest,upcoming,archive,dates,updates',
        ]);
        $query = Recruitment::query()
            ->when($input['q'] ?? null, fn ($query, $term) => $query->where('title', 'like', '%'.$term.'%'))
            ->when($input['year'] ?? null, fn ($query, $year) => $query->where('recruitment_year', $year));
        match ($input['view'] ?? null) {
            'archive' => $query->archived(),
            'upcoming' => $query->upcoming()->whereNull('archived_at'),
            'latest' => $query->published()->verified(),
            'dates' => $query->whereHas('importantDates'),
            'updates' => $query->whereHas('updates'),
            default => null,
        };

        return $this->paginated($query->latest('id')->paginate(20));
    }

    public function show(string $id)
    {
        return $this->result($this->query($id)->withCount(['posts', 'importantDates', 'updates'])->firstOrFail());
    }

    public function store(Request $request)
    {
        $data = $this->fields($request, true);
        $normalized = mb_strtolower(preg_replace('/[^\p{L}\p{N}]+/u', '', $data['advertisement_number']));
        if ($normalized === '') {
            throw ValidationException::withMessages(['advertisement_number' => 'Enter an advertisement reference containing letters or numbers.']);
        }

        return DB::transaction(function () use ($request, $data, $normalized) {
            DB::table('organizations')->where('id', $data['organization_id'])->lockForUpdate()->first();
            $matches = Recruitment::forOrganization($data['organization_id'])->inYear($data['recruitment_year'])
                ->where(function ($query) use ($normalized, $data) {
                    $query->where('normalized_advertisement_number', $normalized)
                        ->orWhere('advertisement_number', $data['advertisement_number'])
                        ->orWhereIn('id', DB::table('recruitment_identifiers')->select('recruitment_id')
                            ->where('identifier_type', 'advertisement')->where('normalized_value', $normalized)
                            ->where('organization_id', $data['organization_id'])->where('recruitment_year', $data['recruitment_year']));
                })->limit(2)->get();
            if ($matches->isNotEmpty()) {
                $existing = $matches->count() === 1 ? $matches->first() : null;
                if ($existing && collect($data)->except(['advertisement_number'])->every(
                    fn ($value, $key) => $value === ($existing->getAttributes()[$key] ?? null)
                        || (is_numeric($value) && is_numeric($existing->getAttributes()[$key] ?? null)
                            && (string) $value === (string) $existing->getAttributes()[$key])
                )) {
                    return $this->result($existing->toArray() + ['decision' => 'SKIP']);
                }

                return response()->json(['success' => false, 'message' => 'An existing recruitment needs identity review.', 'decision' => 'REVIEW_REQUIRED'], 409);
            }

            $record = Recruitment::create($data + [
                'slug' => substr(Str::slug($data['title']) ?: 'recruitment', 0, 130).'-'.strtolower((string) Str::ulid()),
                'normalized_advertisement_number' => $normalized,
            ]);
            DB::table('recruitment_identifiers')->insert([
                'recruitment_id' => $record->id, 'organization_id' => $record->organization_id,
                'recruitment_year' => $record->recruitment_year, 'identifier_type' => 'advertisement',
                'raw_value' => $record->advertisement_number, 'normalized_value' => $normalized,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->record($request, $record, 'created', []);

            return $this->result($record->fresh()->toArray() + ['decision' => 'CREATE'], 201);
        }, 3);
    }

    public function update(Request $request, string $id)
    {
        $data = $this->fields($request, false);

        return DB::transaction(function () use ($request, $id, $data) {
            $record = $this->query($id)->lockForUpdate()->firstOrFail();
            abort_if($record->verification_status === 'verified' || $record->publication_status === 'published', 409, 'Unpublish and reopen review before editing verified facts.');
            $before = $record->getAttributes();
            $record->fill($data);
            $changed = $record->getDirty();
            if (! $changed) {
                return $this->result($record->toArray() + ['decision' => 'SKIP']);
            }
            $record->save();
            $this->record($request, $record, 'updated', array_intersect_key($before, $changed));

            return $this->result($record->toArray() + ['decision' => 'UPDATE']);
        }, 3);
    }

    public function workflow(Request $request, string $id, string $action)
    {
        $input = $request->validate([
            'evidence_url' => ($action === 'verify' ? 'required' : 'nullable').'|url:https|max:2048',
            'slug' => ($action === 'change-slug' ? 'required' : 'nullable').'|string|max:160|regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',
        ]);

        return DB::transaction(function () use ($request, $id, $action, $input) {
            $record = $this->query($id)->lockForUpdate()->firstOrFail();
            $before = $record->getAttributes();
            if ($action === 'change-slug') {
                $slug = $input['slug'];
                if ($slug === $record->slug) {
                    return $this->result($record);
                }
                DB::table('roles')->where('slug', 'super-admin')->lockForUpdate()->first();
                if (Recruitment::where('slug', $slug)->exists()
                    || DB::table('recruitment_slug_redirects')->where('old_slug', $slug)->exists()
                    || in_array($slug, ['latest', 'upcoming', 'closing-soon', 'archive', 'updates'], true)) {
                    throw ValidationException::withMessages(['slug' => 'This URL is reserved or already used.']);
                }
                DB::table('recruitment_slug_redirects')->insert([
                    'recruitment_id' => $record->id, 'old_slug' => $record->slug,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                // The ordinary model update path deliberately forbids identity changes.
                DB::table('recruitments')->where('id', $record->id)->update(['slug' => $slug, 'updated_at' => now()]);
                $record->refresh();
                $this->record($request, $record, $action, ['slug' => $before['slug']]);

                return $this->result($record);
            }
            $changes = match ($action) {
                'submit-review' => $record->publication_status === 'draft' ? ['publication_status' => 'in_review'] : [],
                'verify' => $record->publication_status === 'in_review' && ! empty($input['evidence_url']) ? ['verification_status' => 'verified', 'official_notification_url' => $input['evidence_url'], 'last_verified_at' => now()] : [],
                'approve' => $record->publication_status === 'in_review' && $record->verification_status === 'verified' ? ['publication_status' => 'approved'] : [],
                'publish' => $record->publication_status === 'approved' && $record->verification_status === 'verified' ? ['publication_status' => 'published', 'first_published_at' => $record->first_published_at ?? now()] : [],
                'unpublish' => $record->publication_status === 'published' ? ['publication_status' => 'draft', 'verification_status' => 'unverified'] : [],
                'archive' => $record->archived_at === null ? ['archived_at' => now()] : [],
                default => [],
            };
            if (! $changes) {
                throw ValidationException::withMessages(['status' => 'This action requires the appropriate review state and evidence.']);
            }
            $record->update($changes);
            if (isset($changes['publication_status'])) {
                DB::table('recruitment_status_history')->insert([
                    'recruitment_id' => $record->id, 'status_type' => 'publication',
                    'old_status' => $before['publication_status'], 'new_status' => $changes['publication_status'],
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            $this->record($request, $record, $action, array_intersect_key($before, $changes));

            return $this->result($record->fresh());
        }, 3);
    }

    public function children(string $id, string $section)
    {
        $record = $this->query($id)->firstOrFail();
        $relation = match ($section) {
            'posts' => $record->posts(),
            'dates' => $record->importantDates(),
            'updates' => $record->updates(),
            'timeline' => $record->timelineEvents(),
            'revisions' => $record->revisions(),
        };

        return $this->paginated($relation->latest('id')->paginate(20));
    }

    public function addChild(Request $request, string $id, string $section)
    {
        $rules = match ($section) {
            'posts' => ['title' => 'required|string|max:255', 'advertised_vacancies' => 'nullable|integer|between:0,1000000', 'salary_min' => 'nullable|numeric|min:0|max:9999999999', 'salary_max' => 'nullable|numeric|min:0|max:9999999999|gte:salary_min',
                'minimum_age' => 'nullable|integer|between:0,120',
                'maximum_age' => 'nullable|integer|between:0,120|gte:minimum_age',
                'age_cutoff_date' => 'nullable|date_format:Y-m-d|required_with:minimum_age,maximum_age',
                'experience_months' => 'nullable|integer|between:0,1200',
                'additional_requirements' => 'nullable|string|max:3000',
                'qualification_id' => 'nullable|integer|exists:qualifications,id|required_with:minimum_marks',
                'job_category_id' => 'nullable|integer|exists:job_categories,id',
                'district_id' => 'nullable|integer|exists:districts,id',
                'minimum_marks' => 'nullable|numeric|between:0,100',
            ],
            'dates' => ['title' => 'required|string|max:255', 'event_type' => 'required|alpha_dash|max:48', 'start_date' => 'nullable|date_format:Y-m-d|required_without:end_date', 'end_date' => 'nullable|date_format:Y-m-d|after_or_equal:start_date'],
            'updates' => ['title' => 'required|string|max:255', 'update_type' => 'required|alpha_dash|max:48', 'summary' => 'nullable|string|max:12000'],
        };
        $data = $request->validate($rules);

        return DB::transaction(function () use ($request, $id, $section, $data) {
            $record = $this->query($id)->lockForUpdate()->firstOrFail();
            abort_if($section !== 'updates' && $record->verification_status === 'verified', 409);
            $now = now();
            $table = match ($section) {
                'posts' => 'recruitment_posts',
                'dates' => 'recruitment_important_dates',
                'updates' => 'recruitment_updates',
            };
            if ($section === 'dates') {
                $data['precision'] = 'date';
            }
            if ($section === 'updates') {
                $data['content_fingerprint'] = hash('sha256', json_encode($data, JSON_THROW_ON_ERROR));
                $existing = DB::table($table)->where('recruitment_id', $record->id)
                    ->where('content_fingerprint', $data['content_fingerprint'])->first();
                if ($existing) {
                    return $this->result($existing);
                }
            }
            $qualification = $data['qualification_id'] ?? null;
            $marks = $data['minimum_marks'] ?? null;
            $district = $data['district_id'] ?? null;
            unset($data['qualification_id'], $data['minimum_marks'], $data['district_id']);
            $child = DB::table($table)->insertGetId($data + [
                'recruitment_id' => $record->id, 'created_at' => $now, 'updated_at' => $now,
            ]);
            if ($section === 'posts' && $qualification !== null) {
                DB::table('recruitment_post_qualifications')->insert([
                    'recruitment_post_id' => $child, 'qualification_id' => $qualification, 'minimum_marks' => $marks,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
            if ($section === 'posts' && $district !== null) {
                DB::table('recruitment_post_locations')->insert([
                    'recruitment_post_id' => $child, 'district_id' => $district,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
            $this->record($request, $record, $section.'.created', []);

            return $this->result(DB::table($table)->where('id', $child)->first(), 201);
        }, 3);
    }

    public function reviseDate(Request $request, string $id, int $dateId)
    {
        $input = $request->validate([
            'start_date' => 'nullable|required_without:end_date|date_format:Y-m-d',
            'end_date' => 'nullable|date_format:Y-m-d|after_or_equal:start_date',
            'reason' => 'required|string|max:255',
        ]);

        return DB::transaction(function () use ($request, $id, $dateId, $input) {
            $record = $this->query($id)->lockForUpdate()->firstOrFail();
            $query = DB::table('recruitment_important_dates')->where('recruitment_id', $record->id)->where('id', $dateId);
            $previous = $query->first();
            abort_unless($previous, 404);
            abort_if($record->verification_status === 'verified' || $previous->verification_status === 'verified'
                || $previous->precision !== 'date', 409);
            $start = $input['start_date'] ?? null;
            $end = $input['end_date'] ?? null;
            if ($previous->start_date === $start && $previous->end_date === $end) {
                return $this->result($previous);
            }
            $now = now();
            DB::table('recruitment_date_revisions')->insert([
                'recruitment_important_date_id' => $dateId, 'reason' => $input['reason'],
                'old_start_date' => $previous->start_date, 'new_start_date' => $start,
                'old_end_date' => $previous->end_date, 'new_end_date' => $end,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            (clone $query)->update(['start_date' => $start, 'end_date' => $end, 'updated_at' => $now]);
            $this->record($request, $record, 'date.revised', []);

            return $this->result($query->first());
        }, 3);
    }

    public function publishUpdate(Request $request, string $id, int $updateId, PublishUpdate $publisher)
    {
        $input = $request->validate(['evidence_url' => 'required|url:https|max:2048']);

        return DB::transaction(function () use ($request, $id, $updateId, $input, $publisher) {
            $record = $this->query($id)->lockForUpdate()->firstOrFail();

            return $this->result($publisher->publish($record, $updateId, $input['evidence_url'], $request->user()->id));
        }, 3);
    }

    private function fields(Request $request, bool $create): array
    {
        return $request->validate([
            'title' => ($create ? 'required' : 'sometimes|required').'|string|max:255',
            'title_gu' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:12000',
            'total_advertised_vacancies' => 'nullable|integer|min:0|max:1000000',
            'application_start_date' => 'nullable|date_format:Y-m-d',
            'application_deadline' => 'nullable|date_format:Y-m-d',
            'official_notification_url' => 'nullable|url:https|max:2048',
            'official_application_url' => 'nullable|url:https|max:2048',
            'official_publication_date' => 'nullable|date_format:Y-m-d',
            ...($create ? [
                'organization_id' => 'required|integer|exists:organizations,id',
                'recruitment_year' => 'required|integer|between:1900,2100',
                'advertisement_number' => 'required|string|max:255',
            ] : []),
        ]);
    }

    private function query(string $id)
    {
        return ctype_digit($id) ? Recruitment::whereKey($id) : Recruitment::where('public_id', $id);
    }

    private function record(Request $request, Recruitment $record, string $action, array $before): void
    {
        $now = now();
        $event = 'recruitment.'.$action;
        foreach ($before as $field => $value) {
            $current = $record->getAttributes()[$field] ?? null;
            if ($current === $value) {
                continue;
            }
            DB::table('recruitment_revisions')->insert([
                'recruitment_id' => $record->id, 'field_name' => $field,
                'old_value' => json_encode($value, JSON_THROW_ON_ERROR),
                'new_value' => json_encode($current, JSON_THROW_ON_ERROR),
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        AdminAudit::record($request->user()->id, $event, 'recruitment', $record->id, null, null);
        DB::table('outbox_events')->insert([
            'event_type' => $event, 'aggregate_type' => 'recruitment', 'aggregate_id' => $record->id,
            'idempotency_key' => (string) Str::ulid(),
            'payload' => json_encode(['public_id' => $record->public_id], JSON_THROW_ON_ERROR),
            'available_at' => $now, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }
}
