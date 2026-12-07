<?php

namespace App\Http\Controllers\Api\V1\Internal;

use App\Support\Crawler\WorkerQueue;
use App\Support\Publishing\OfficialRecruitments;
use App\Support\Sources\SourceAdapterRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class CrawlerWorkerController
{
    public function __construct(private WorkerQueue $queue) {}

    public function configuration(Request $request): JsonResponse
    {
        $this->authenticate($request);

        return $this->result([
            'schema_version' => 1,
            'execution_enabled' => $this->enabled(),
            'supported_adapters' => SourceAdapterRegistry::WORKER_ADAPTERS,
        ]);
    }

    public function claim(Request $request): JsonResponse
    {
        $this->authenticate($request);
        abort_unless($this->enabled(), 403);

        return $this->result($this->queue->claim());
    }

    public function complete(Request $request, int $id): JsonResponse
    {
        $this->authenticate($request);
        abort_unless($this->enabled(), 403);
        $data = $request->validate([
            'lease_token' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/D'],
            'error' => ['nullable', 'string', 'max:64'],
            'retry_after_seconds' => ['nullable', 'integer', 'between:0,86400'],
            'items' => ['array', 'max:200'],
            'items.*' => ['array:url,title,kind'],
            'items.*.url' => ['required', 'string', 'max:2048'],
            'items.*.title' => ['nullable', 'string', 'max:255'],
            'items.*.kind' => ['required', 'string', 'regex:/^[a-z][a-z0-9_]{0,31}$/D'],
        ]);

        if (! array_key_exists('items', $data) && empty($data['error'])) {
            throw ValidationException::withMessages(['items' => 'Provide results or an error code.']);
        }

        return $this->result($this->queue->complete($id, $data));
    }

    public function gpscRecruitments(Request $request, OfficialRecruitments $importer): JsonResponse
    {
        $this->authenticate($request);
        abort_unless($this->enabled() && config('publishing.enabled') && config('publishing.gpsc_enabled'), 403);
        abort_if(strlen($request->getContent()) > 32768, 413);
        $data = $request->validate([
            'records' => ['present', 'array', 'max:25'],
            'records.*' => ['array:advertisement_number,title,vacancies,deadline,official_url,apply_url'],
            'records.*.advertisement_number' => ['required', 'string', 'distinct', 'regex:/\A[0-9]{1,5}\/20[0-9]{2}-[0-9]{2}\z/'],
            'records.*.title' => ['required', 'string', 'max:255', 'not_regex:/[<>\x00-\x1f]/'],
            'records.*.vacancies' => ['required', 'integer', 'between:1,999999'],
            'records.*.deadline' => ['required', 'date_format:Y-m-d\TH:i:sP'],
            'records.*.official_url' => ['required', 'string', 'distinct', 'max:255', 'regex:~\Ahttps://gpsc\.gujarat\.gov\.in/AdvertisementDetail\?no=[0-9]+&tab=Advertisement\z~'],
            'records.*.apply_url' => ['required', 'string', 'max:255', 'regex:~\Ahttps://gpsc-ojas\.gujarat\.gov\.in/AdvtList\.aspx\?type=[A-Za-z0-9+/=%_-]+\z~'],
        ]);

        return $this->result($importer->import($data['records'], 'gpsc'));
    }

    public function smcRecruitments(Request $request, OfficialRecruitments $importer): JsonResponse
    {
        $this->authenticate($request);
        abort_unless($this->enabled() && config('publishing.enabled') && config('publishing.smc_enabled'), 403);
        abort_if(strlen($request->getContent()) > 32768, 413);
        $data = $request->validate([
            'records' => ['present', 'array', 'max:25'],
            'records.*' => ['array:advertisement_number,title,vacancies,starts,deadline,official_url,apply_url'],
            'records.*.advertisement_number' => ['required', 'string', 'distinct', 'regex:/\A[0-9]{1,6}\/20[0-9]{2}\z/'],
            'records.*.title' => ['required', 'string', 'max:255', 'not_regex:/[<>\x00-\x1f]/'],
            'records.*.vacancies' => ['required', 'integer', 'between:1,999999'],
            'records.*.starts' => ['required', 'date_format:Y-m-d\TH:i:sP'],
            'records.*.deadline' => ['required', 'date_format:Y-m-d\TH:i:sP'],
            'records.*.official_url' => ['required', 'string', 'distinct', 'regex:~\Ahttps://www\.suratmunicipal\.gov\.in/Contents/Jobs/Opening/[0-9]+\.pdf\z~i'],
            'records.*.apply_url' => ['required', 'in:https://www.suratmunicipal.gov.in/recruitment/'],
        ]);

        return $this->result($importer->import($data['records'], 'smc'));
    }

    private function authenticate(Request $request): void
    {
        $token = config('crawler_worker.token');
        abort_unless(is_string($token) && strlen($token) >= 32 && hash_equals($token, $request->bearerToken() ?? ''), 401);
    }

    private function enabled(): bool
    {
        return config('crawler_worker.execution_enabled') === true;
    }

    private function result(mixed $data): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $data])->header('Cache-Control', 'private, no-store');
    }
}
