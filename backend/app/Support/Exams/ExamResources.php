<?php

namespace App\Support\Exams;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class ExamResources
{
    public const KINDS = ['calendar', 'call-letters', 'syllabus', 'papers', 'answer-keys', 'results', 'merit-lists', 'cut-offs', 'study-materials'];

    public function listing(array $filters, bool $public): Builder
    {
        $query = DB::table('exam_resources as resource')
            ->leftJoin('recruitments as recruitment', 'recruitment.id', '=', 'resource.recruitment_id')
            ->leftJoin('recruitment_exam_stages as stage', 'stage.id', '=', 'resource.recruitment_exam_stage_id')
            ->leftJoin('examination_types as exam', 'exam.id', '=', 'resource.examination_type_id')
            ->join('exam_resource_revisions as revision', function ($join) use ($public) {
                $join->on('revision.exam_resource_id', '=', 'resource.id');
                if ($public) {
                    $join->on('revision.version', '=', 'resource.published_version');
                } else {
                    $join->whereRaw('revision.version = (SELECT MAX(latest.version) FROM exam_resource_revisions latest WHERE latest.exam_resource_id = resource.id)');
                }
            })
            ->when($filters['kind'] ?? null, fn ($query, $kind) => $query->where('resource.kind', $kind))
            ->when($filters['year'] ?? null, fn ($query, $year) => $query->where('resource.exam_year', $year))
            ->when($filters['recruitment'] ?? null, fn ($query, $slug) => $query->where('recruitment.slug', $slug))
            ->orderByDesc('resource.exam_year')->orderByDesc('resource.id');

        if ($public) {
            $query->where(fn ($query) => $query->whereNull('resource.recruitment_id')
                ->orWhere(fn ($parent) => $parent->where('recruitment.publication_status', 'published')
                    ->where('recruitment.verification_status', 'verified')));
        }

        return $query->select('resource.public_id', 'resource.kind', 'resource.exam_year', 'resource.archived_at',
            'resource.published_version', 'revision.version', 'revision.title', 'revision.exam_date',
            'revision.evidence_url', 'revision.attachment_url', 'recruitment.slug as recruitment_slug',
            'recruitment.title as recruitment_title', 'stage.name as stage_name', 'exam.name_en as exam_name');
    }
}
