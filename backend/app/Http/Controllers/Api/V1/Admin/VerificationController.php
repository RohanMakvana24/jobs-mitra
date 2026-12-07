<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Support\AdminPrivileges;
use App\Support\Verification\ProposalReview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class VerificationController extends ManagementController
{
    public function __construct(private ProposalReview $reviews) {}

    public function index(Request $request)
    {
        $input = $request->validate(['id' => 'sometimes|integer|min:1']);
        $page = $this->reviews->proposals()->when(isset($input['id']), fn ($query) => $query->where('records.id', $input['id']))
            ->orderByDesc('records.id')->paginate(20);
        $reviews = $this->reviews->reviews($page->getCollection()->pluck('id')->all());

        return $this->paginated($page->through(fn ($row) => [
            'id' => $row->id, 'title' => json_decode($row->discovery_metadata ?? '{}', true)['title'] ?? '',
            'source_url' => $row->url, 'proposal' => json_decode($row->payload, true),
            'review' => $reviews[$row->id] ?? null,
        ]));
    }

    public function organizations(Request $request)
    {
        $input = $request->validate(['q' => 'sometimes|nullable|string|max:100']);

        return $this->result(DB::table('organizations')
            ->when($input['q'] ?? null, fn ($query, $term) => $query->whereLike('name_en', '%'.$term.'%'))
            ->orderBy('name_en')->limit(30)->get(['id', 'name_en as name']));
    }

    public function matches(Request $request, int $id)
    {
        $input = $request->validate([
            'organization_id' => 'sometimes|integer|min:1',
            'recruitment_year' => 'sometimes|integer|between:1900,2100',
            'advertisement_number' => 'sometimes|string|max:255',
        ]);
        $proposal = $this->reviews->proposals()->where('records.id', $id)->first();
        abort_unless($proposal, 404);

        return $this->result($this->reviews->matches($proposal, $input));
    }

    public function decide(Request $request, int $id)
    {
        $input = $request->validate([
            'action' => 'required|in:hold,reject,link',
            'reason' => 'required|string|max:2000',
            'kind' => ['required_if:action,link', 'prohibited_unless:action,link', Rule::in(ProposalReview::KINDS)],
            'title' => 'required_if:action,link|prohibited_unless:action,link|string|max:255',
            'official_url' => 'required_if:action,link|prohibited_unless:action,link|string|max:2048',
            'recruitment_id' => 'required_if:action,link|prohibited_unless:action,link|integer|min:1',
            'organization_id' => 'required_if:action,link|prohibited_unless:action,link|integer|min:1',
            'recruitment_year' => 'required_if:action,link|prohibited_unless:action,link|integer|between:1900,2100',
            'advertisement_number' => 'required_if:action,link|prohibited_unless:action,link|string|max:255',
            'application_deadline' => 'prohibited_unless:kind,recruitment|nullable|date_format:Y-m-d',
            'vacancies' => 'prohibited_unless:kind,recruitment|nullable|integer|between:0,1000000',
            'apply_url' => 'prohibited_unless:kind,recruitment|nullable|string|max:2048',
        ]);
        if ($input['action'] === 'link' && $input['kind'] !== 'recruitment') {
            abort_unless(AdminPrivileges::has($request->user(), 'recruitments.updates.manage'), 403);
        }

        return $this->result($this->reviews->decide($id, $request->user()->id, $input));
    }
}
