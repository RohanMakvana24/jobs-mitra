<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\Extraction\OpenRouterGateway;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OpenRouterGatewayTest extends TestCase
{
    private const API = '/api/v1/admin/openrouter/keys';

    private const COMPLETIONS = 'https://openrouter.ai/api/v1/chat/completions';

    private const KEY_ENDPOINT = 'https://openrouter.ai/api/v1/key';

    private const FIRST = 'sk-or-v1-1234567890abcdefghijklmnopqrstuv';

    private const SECOND = 'sk-or-v1-1234567890abcdefghijklmnopqrstwx';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'session.driver' => 'array',
            'cache.limiter' => 'array',
        ]);
        Artisan::call('migrate');
        $this->seed(MasterDataSeeder::class);
        Http::preventStrayRequests();
    }

    public function test_only_super_admins_manage_keys_and_secrets_are_never_returned_or_audited(): void
    {
        Role::where('slug', 'admin')->firstOrFail()->permissions()->syncWithoutDetaching([
            Permission::where('slug', 'admin.settings')->value('id'),
        ]);
        $this->actingAs($this->user('admin'))->getJson(self::API)->assertForbidden();
        Auth::forgetGuards();
        $this->actingAs($this->user('super-admin'), 'web');
        $id = $this->postJson(self::API, ['label' => 'Primary', 'key' => self::FIRST, 'priority' => 5])
            ->assertCreated()->assertJsonPath('data.last_four', 'stuv')
            ->assertJsonMissingPath('data.key')->assertJsonMissingPath('data.encrypted_key')
            ->assertDontSee(self::FIRST)->json('data.id');
        $stored = DB::table('openrouter_keys')->where('id', $id)->value('encrypted_key');
        $this->assertNotSame(self::FIRST, $stored);
        $this->assertSame(self::FIRST, Crypt::decryptString($stored));

        $this->patchJson(self::API.'/'.$id, ['key' => self::SECOND, 'enabled' => false])
            ->assertOk()->assertJsonPath('data.last_four', 'stwx')->assertJsonPath('data.enabled', false)
            ->assertDontSee(self::SECOND);
        $this->getJson(self::API)->assertOk()->assertJsonCount(1, 'data')->assertDontSee(self::SECOND);
        $this->assertDatabaseHas('audit_logs', ['entity_id' => $id, 'action' => 'admin.openrouter_key.rotated']);
        $audited = DB::table('audit_logs')->where('entity_type', 'openrouter_key')->pluck('after_values')->implode(' ');
        $this->assertStringNotContainsString(self::FIRST, $audited);
        $this->assertStringNotContainsString(self::SECOND, $audited);
        $this->assertStringNotContainsString('stwx', $audited);
    }

    public function test_key_test_only_reads_key_metadata_and_key_count_is_bounded(): void
    {
        $this->actingAs($this->user('super-admin'));
        $id = $this->key(self::FIRST, 1);
        Http::fake([self::KEY_ENDPOINT => Http::response(['data' => ['label' => self::FIRST]])]);
        $this->postJson(self::API.'/'.$id.'/test')
            ->assertOk()->assertJsonPath('data.status', 'valid')->assertDontSee(self::FIRST);
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => $request->url() === self::KEY_ENDPOINT && $request->method() === 'GET');
        for ($priority = 2; $priority <= 5; $priority++) {
            $this->key(self::SECOND, $priority, false);
        }
        $this->postJson(self::API, ['label' => 'Extra', 'key' => self::SECOND, 'priority' => 6])
            ->assertUnprocessable()->assertJsonValidationErrors('key');
        $this->assertDatabaseCount('openrouter_keys', 5);
    }

    public function test_gateway_uses_only_free_structured_output_with_credential_failover(): void
    {
        $primary = $this->key(self::FIRST, 1);
        $this->key(self::SECOND, 2);
        Http::fake([self::COMPLETIONS => Http::sequence()
            ->push(['error' => ['message' => self::FIRST]], 401)
            ->push($this->completion())]);

        $result = app(OpenRouterGateway::class)->extract($this->evidence());

        $this->assertSame('success', $result['status']);
        $this->assertSame('2026-12-07', $result['payload']['application_deadline']);
        Http::assertSentCount(2);
        $requests = Http::recorded()->map(fn (array $pair) => $pair[0]);
        $this->assertTrue($requests[0]->hasHeader('Authorization', 'Bearer '.self::FIRST));
        $this->assertTrue($requests[1]->hasHeader('Authorization', 'Bearer '.self::SECOND));
        foreach ($requests as $request) {
            $this->assertSame('openrouter/free', $request['model']);
            $this->assertFalse(isset($request['models']));
            $this->assertTrue($request['provider']['require_parameters']);
            $this->assertSame(['prompt' => 0, 'completion' => 0, 'request' => 0], $request['provider']['max_price']);
            $this->assertTrue($request['response_format']['json_schema']['strict']);
        }
        $this->assertDatabaseHas('openrouter_keys', ['id' => $primary, 'status' => 'invalid']);
    }

    public function test_gateway_honors_retry_after_without_rotating_and_does_not_rotate_policy_denials(): void
    {
        $primary = $this->key(self::FIRST, 1);
        $this->key(self::SECOND, 2);
        $this->freezeTime();
        Http::fake([self::COMPLETIONS => Http::sequence()
            ->push(['error' => ['message' => self::FIRST]], 429, ['Retry-After' => '135'])
            ->push(['error' => ['message' => self::FIRST]], 402)
            ->push(['error' => ['message' => self::FIRST]], 403)]);
        $gateway = app(OpenRouterGateway::class);

        $this->assertSame(['status' => 'retry', 'error' => 'free_rate_limited', 'retry_after' => 135], $gateway->extract($this->evidence()));
        $this->travel(1)->seconds();
        $this->assertSame(['status' => 'retry', 'error' => 'free_rate_limited', 'retry_after' => 134], app(OpenRouterGateway::class)->extract($this->evidence()));
        Http::assertSentCount(1);
        $this->travel(134)->seconds();
        $this->assertSame(['status' => 'failed', 'error' => 'credits_required'], $gateway->extract($this->evidence()));
        $this->assertSame(['status' => 'failed', 'error' => 'provider_rejected'], $gateway->extract($this->evidence()));
        Http::assertSentCount(3);
        $this->assertDatabaseHas('openrouter_keys', ['id' => $primary, 'status' => 'untested']);
    }

    public function test_gateway_reads_numeric_reset_and_retries_transient_errors(): void
    {
        $this->key(self::FIRST, 1);
        $this->key(self::SECOND, 2);
        $this->freezeTime();
        $reset = (string) (now()->addMinutes(3)->timestamp * 1000);
        Http::fake([self::COMPLETIONS => Http::sequence()
            ->push(['error' => ['code' => 429]], 429, ['X-RateLimit-Reset' => $reset])
            ->push(['error' => ['message' => self::FIRST]], 503)]);
        $gateway = app(OpenRouterGateway::class);

        $this->assertSame(['status' => 'retry', 'error' => 'free_rate_limited', 'retry_after' => 180], $gateway->extract($this->evidence()));
        $this->travel(180)->seconds();
        $this->assertSame(['status' => 'retry', 'error' => 'provider_unavailable', 'retry_after' => 60], $gateway->extract($this->evidence()));
        Http::assertSentCount(2);
    }

    public function test_gateway_rejects_paid_model_identity_and_unsupported_facts(): void
    {
        $this->key(self::FIRST, 1);
        Http::fake([self::COMPLETIONS => Http::sequence()
            ->push(array_replace($this->completion(), ['model' => 'test/paid']))
            ->push($this->completion(['vacancies' => 999]))
            ->push($this->completion(['vacancies' => 42]))
            ->push($this->completion(['application_deadline' => '2026-12-08']))
            ->push($this->completion(['apply_url' => 'https://example.org/apply-other']))
            ->push($this->completion(['new_field' => 'unexpected']))]);
        $gateway = app(OpenRouterGateway::class);
        $this->assertSame('unsupported_model', $gateway->extract($this->evidence())['error']);
        $this->assertSame('invalid_output', $gateway->extract($this->evidence())['error']);
        $this->assertSame('invalid_output', $gateway->extract($this->evidence())['error']);
        $this->assertSame('invalid_output', $gateway->extract($this->evidence())['error']);
        $this->assertSame('invalid_output', $gateway->extract($this->evidence())['error']);
        $this->assertSame('invalid_output', $gateway->extract($this->evidence())['error']);
    }

    private function evidence(): array
    {
        return [
            'source_title' => 'Exam Board Recruitment',
            'excerpt' => 'Exam Board notice EB/42. Total vacancies: 18. Apply by 7 December 2026. Exam date: 8 December 2026.',
            'source_url' => 'https://example.org/recruitment',
            'links' => ['https://example.org/apply'],
        ];
    }

    private function completion(array $overrides = []): array
    {
        return [
            'model' => 'test/example:free',
            'usage' => ['cost' => 0],
            'choices' => [[
                'finish_reason' => 'stop',
                'message' => ['content' => json_encode(array_replace([
                    'kind' => 'recruitment',
                    'title' => 'Exam Board Recruitment',
                    'organization' => 'Exam Board',
                    'advertisement_number' => 'EB/42',
                    'vacancies' => 18,
                    'application_deadline' => '2026-12-07',
                    'apply_url' => 'https://example.org/apply',
                ], $overrides), JSON_THROW_ON_ERROR)],
            ]],
        ];
    }

    private function key(string $secret, int $priority, bool $enabled = true): int
    {
        return DB::table('openrouter_keys')->insertGetId([
            'label' => 'Key '.$priority,
            'encrypted_key' => Crypt::encryptString($secret),
            'last_four' => substr($secret, -4),
            'priority' => $priority,
            'enabled' => $enabled,
        ]);
    }

    private function user(string $role): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', $role)->firstOrFail());

        return $user->fresh();
    }
}
