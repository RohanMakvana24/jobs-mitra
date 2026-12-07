<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Support\AdminAudit;
use App\Support\AdminPrivileges;
use App\Support\Extraction\OpenRouterGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OpenRouterKeyController extends ManagementController
{
    private const METADATA = ['id', 'label', 'last_four', 'priority', 'enabled', 'status'];

    public function index(Request $request): JsonResponse
    {
        $this->authorizeActor($request);

        return $this->result(DB::table('openrouter_keys')->orderBy('priority')->orderBy('id')
            ->get(self::METADATA)->map($this->metadata(...)));
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorizeActor($request);
        $data = $request->validate($this->rules('required'));

        $key = DB::transaction(function () use ($request, $data): array {
            AdminPrivileges::lock();
            $this->authorizeActor($request);
            if (DB::table('openrouter_keys')->count() >= 5) {
                throw ValidationException::withMessages(['key' => 'You can store up to five OpenRouter keys.']);
            }

            $id = DB::table('openrouter_keys')->insertGetId([
                'label' => $data['label'],
                'priority' => $data['priority'],
                ...$this->secret($data['key']),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $key = $this->find($id);
            $this->audit($request, 'created', $id, null, $key);

            return $key;
        }, 3);

        return $this->result($key, 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $this->authorizeActor($request);
        $data = $request->validate($this->rules('sometimes') + ['enabled' => ['sometimes', 'required', 'boolean']]);

        return $this->result(DB::transaction(function () use ($request, $data, $id): array {
            AdminPrivileges::lock();
            $this->authorizeActor($request);
            $previous = $this->find($id);
            if (isset($data['key'])) {
                $data += $this->secret($data['key']);
                unset($data['key']);
            }
            if ($data !== []) {
                DB::table('openrouter_keys')->where('id', $id)->update($data + ['updated_at' => now()]);
            }
            $key = $this->find($id);
            if ($previous !== $key || isset($data['encrypted_key'])) {
                $this->audit($request, isset($data['encrypted_key']) ? 'rotated' : 'updated', $id, $previous, $key);
            }

            return $key;
        }, 3));
    }

    public function test(Request $request, int $id, OpenRouterGateway $gateway): JsonResponse
    {
        $this->authorizeActor($request);
        $previous = $this->find($id);
        $gateway->testKey($id);
        $key = $this->find($id);
        $this->audit($request, 'tested', $id, $previous, $key);

        return $this->result($key);
    }

    private function authorizeActor(Request $request): void
    {
        $actor = AdminPrivileges::actor($request->user()->id, 'admin.settings');
        abort_unless(AdminPrivileges::superAdmin($actor), 403);
    }

    private function rules(string $presence): array
    {
        return [
            'label' => [$presence, 'required', 'string', 'max:80', 'not_regex:/sk-or-/i'],
            'priority' => [$presence, 'required', 'integer', 'between:1,100'],
            'key' => [$presence, 'required', 'string', 'regex:/\Ask-or-v1-[a-zA-Z0-9]{16,128}\z/'],
        ];
    }

    private function secret(#[\SensitiveParameter] string $key): array
    {
        return [
            'encrypted_key' => Crypt::encryptString($key),
            'last_four' => substr($key, -4),
            'status' => 'untested',
        ];
    }

    private function find(int $id): array
    {
        $row = DB::table('openrouter_keys')->where('id', $id)->first(self::METADATA);
        abort_if($row === null, 404);

        return $this->metadata($row);
    }

    private function metadata(object $row): array
    {
        return [
            'id' => (int) $row->id,
            'label' => $row->label,
            'last_four' => $row->last_four,
            'priority' => (int) $row->priority,
            'enabled' => (bool) $row->enabled,
            'status' => $row->status,
        ];
    }

    private function audit(Request $request, string $action, int $id, ?array $before, array $after): void
    {
        $safeFields = array_flip(['priority', 'enabled', 'status']);
        AdminAudit::record($request->user()->id, 'admin.openrouter_key.'.$action, 'openrouter_key', $id,
            $before === null ? null : array_intersect_key($before, $safeFields),
            array_intersect_key($after, $safeFields));
    }
}
