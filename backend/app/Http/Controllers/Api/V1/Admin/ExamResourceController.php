<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Support\AdminAudit;
use App\Support\Exams\ExamResources;
use App\Support\Sources\SourceUrl;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class ExamResourceController extends ManagementController
{
    public function index(Request $request, ExamResources $resources)
    {
        return $this->paginated($resources->listing($this->filters($request), false)->paginate(20));
    }

    public function publicIndex(Request $request, ExamResources $resources)
    {
        return $this->paginated($resources->listing($this->filters($request), true)->paginate(20));
    }

    public function options(Request $request)
    {
        $input = $request->validate(['q' => 'nullable|string|max:100', 'recruitment_id' => 'nullable|integer|min:1']);
        $recruitments = DB::table('recruitments')->when($input['q'] ?? null,
            fn ($query, $term) => $query->whereLike('title', '%'.$term.'%')->orWhere('public_id', $term))
            ->latest('id')->limit(30)->get(['id', 'title']);

        return $this->result([
            'recruitments' => $recruitments,
            'exam_types' => DB::table('examination_types')->where('is_active', true)->orderBy('name_en')->get(['id', 'name_en as title']),
            'stages' => empty($input['recruitment_id']) ? [] : DB::table('recruitment_exam_stages')
                ->where('recruitment_id', $input['recruitment_id'])->orderBy('sequence')->limit(100)->get(['id', 'name as title']),
        ]);
    }

    public function addStage(Request $request)
    {
        $data = $request->validate([
            'recruitment_id' => 'required|integer|exists:recruitments,id',
            'name' => 'required|string|max:255',
        ]);

        return DB::transaction(function () use ($request, $data) {
            DB::table('recruitments')->where('id', $data['recruitment_id'])->lockForUpdate()->firstOrFail();
            $stages = DB::table('recruitment_exam_stages')->where('recruitment_id', $data['recruitment_id']);
            $id = (clone $stages)->where('name', $data['name'])->value('id');
            if ($id === null) {
                $id = DB::table('recruitment_exam_stages')->insertGetId($data + [
                    'sequence' => ((int) $stages->max('sequence')) + 1, 'created_at' => now(), 'updated_at' => now(),
                ]);
                AdminAudit::record($request->user()->id, 'admin.exam_stage.created', 'recruitment_exam_stage', $id, null, $data);
            }

            return $this->result(['id' => $id, 'title' => $data['name']]);
        }, 3);
    }

    public function store(Request $request)
    {
        $identity = $request->validate([
            'kind' => ['required', Rule::in(ExamResources::KINDS)],
            'exam_year' => 'required|integer|between:1,9999',
            'recruitment_id' => 'nullable|integer|exists:recruitments,id',
            'recruitment_exam_stage_id' => 'nullable|integer',
            'examination_type_id' => 'nullable|required_without:recruitment_id|integer|exists:examination_types,id',
        ]);
        if (isset($identity['recruitment_exam_stage_id']) && ! DB::table('recruitment_exam_stages')
            ->where('id', $identity['recruitment_exam_stage_id'])->where('recruitment_id', $identity['recruitment_id'] ?? null)->exists()) {
            throw ValidationException::withMessages(['recruitment_exam_stage_id' => 'Choose a stage from this recruitment.']);
        }
        $revision = $this->revision($request);
        $this->requireDate($identity['kind'], $revision);
        $publicId = (string) Str::ulid();

        DB::transaction(function () use ($request, $identity, $revision, $publicId) {
            $id = DB::table('exam_resources')->insertGetId($identity + [
                'public_id' => $publicId, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->append($id, 1, $request->user()->id, $revision);
        }, 3);

        return $this->result(['public_id' => $publicId, 'version' => 1], 201);
    }

    public function history(string $publicId)
    {
        $resource = DB::table('exam_resources')->where('public_id', $publicId)->firstOrFail();

        return $this->paginated(DB::table('exam_resource_revisions')->where('exam_resource_id', $resource->id)
            ->orderByDesc('version')->paginate(20, ['version', 'title', 'exam_date', 'evidence_url', 'attachment_url', 'reason', 'created_at']));
    }

    public function revise(Request $request, string $publicId)
    {
        $data = $this->revision($request);
        $expected = $request->validate(['version' => 'required|integer|min:1'])['version'];

        return DB::transaction(function () use ($request, $publicId, $data, $expected) {
            $record = $this->lock($publicId);
            $this->requireDate($record->kind, $data);
            $version = $this->latestVersion($record->id);
            abort_if($version !== (int) $expected || $record->archived_at, 409);
            $this->append($record->id, $version + 1, $request->user()->id, $data);

            return $this->result(['version' => $version + 1], 201);
        }, 3);
    }

    public function publish(Request $request, string $publicId)
    {
        $version = (int) $request->validate(['version' => 'required|integer|min:1'])['version'];

        return DB::transaction(function () use ($request, $publicId, $version) {
            $record = $this->lock($publicId);
            abort_if($record->archived_at || $this->latestVersion($record->id) !== $version, 409);
            if ((int) $record->published_version !== $version) {
                DB::table('exam_resources')->where('id', $record->id)->update(['published_version' => $version, 'updated_at' => now()]);
                AdminAudit::record($request->user()->id, 'admin.exam_resource.published', 'exam_resource', $record->id,
                    ['version' => $record->published_version], ['version' => $version]);
            }

            return $this->result(['published_version' => $version]);
        }, 3);
    }

    public function archive(Request $request, string $publicId)
    {
        return DB::transaction(function () use ($request, $publicId) {
            $record = $this->lock($publicId);
            abort_unless($record->published_version, 409);
            if (! $record->archived_at) {
                DB::table('exam_resources')->where('id', $record->id)->update(['archived_at' => now(), 'updated_at' => now()]);
                AdminAudit::record($request->user()->id, 'admin.exam_resource.archived', 'exam_resource', $record->id, null, null);
            }

            return $this->result(['archived' => true]);
        }, 3);
    }

    private function filters(Request $request): array
    {
        return $request->validate([
            'kind' => ['nullable', Rule::in(ExamResources::KINDS)],
            'year' => 'nullable|integer|between:1,9999',
            'recruitment' => 'nullable|alpha_dash|max:160',
        ]);
    }

    private function revision(Request $request): array
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'exam_date' => 'nullable|date_format:Y-m-d',
            'evidence_url' => 'required|string|max:2048',
            'attachment_url' => 'nullable|string|max:2048',
            'reason' => 'required|string|max:1000',
        ]);
        foreach (['evidence_url', 'attachment_url'] as $field) {
            if (! isset($data[$field])) {
                continue;
            }
            $url = SourceUrl::normalize($data[$field]);
            if (! $url || ! str_starts_with($url, 'https://')) {
                throw ValidationException::withMessages([$field => 'Enter a public HTTPS URL.']);
            }
            $data[$field] = $url;
        }

        return $data;
    }

    private function requireDate(string $kind, array $revision): void
    {
        if ($kind === 'calendar' && empty($revision['exam_date'])) {
            throw ValidationException::withMessages(['exam_date' => 'Enter an exam date for this schedule.']);
        }
    }

    private function lock(string $publicId): object
    {
        return DB::table('exam_resources')->where('public_id', $publicId)->lockForUpdate()->firstOrFail();
    }

    private function latestVersion(int $id): int
    {
        return (int) DB::table('exam_resource_revisions')->where('exam_resource_id', $id)->max('version');
    }

    private function append(int $id, int $version, int $actor, array $revision): void
    {
        DB::table('exam_resource_revisions')->insert($revision + [
            'exam_resource_id' => $id, 'version' => $version, 'actor_id' => $actor,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        AdminAudit::record($actor, 'admin.exam_resource.revised', 'exam_resource', $id, null, ['version' => $version]);
    }
}
