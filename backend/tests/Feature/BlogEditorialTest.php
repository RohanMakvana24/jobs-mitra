<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class BlogEditorialTest extends TestCase
{
    public function test_editors_draft_and_publishers_schedule_an_exact_safe_revision(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'session.driver' => 'array', 'cache.limiter' => 'array']);
        Artisan::call('migrate');
        $this->seed(MasterDataSeeder::class);
        $this->travelTo(now()->setDate(2026, 12, 7)->setTime(5, 0));
        $path = '/api/v1/admin/blogs';
        $public = '/api/v1/blogs';
        $this->getJson($path)->assertUnauthorized();

        $editor = User::factory()->create();
        $editor->roles()->attach(Role::where('slug', 'editor')->value('id'));
        $this->actingAs($editor->fresh(), 'web');
        $category = $this->postJson($path.'/taxonomy/categories', ['name' => 'Fixture category', 'slug' => 'fixture-category'])
            ->assertCreated()->json('data.id');
        $tag = $this->postJson($path.'/taxonomy/tags', ['name' => 'Fixture tag', 'slug' => 'fixture-tag'])
            ->assertCreated()->json('data.id');
        $draft = ['slug' => 'fixture-article', 'title' => 'Fixture draft', 'content' => '**Useful** <script>alert(1)</script> [unsafe](javascript:alert(1))',
            'blog_category_id' => $category, 'tag_ids' => [$tag], 'seo_title' => 'Fixture SEO title'];
        $first = $this->postJson($path, $draft)->assertCreated()->json('data');
        $item = $path.'/'.$first['id'];
        $this->postJson($item.'/publication', ['action' => 'publish', 'revision_id' => $first['revision_id']])->assertForbidden();
        $this->getJson($public.'/fixture-article')->assertNotFound();

        $publisher = User::factory()->create();
        $publisher->roles()->attach(Role::where('slug', 'super-admin')->value('id'));
        $this->actingAs($publisher->fresh(), 'web');
        $this->postJson($item.'/publication', ['action' => 'schedule', 'revision_id' => $first['revision_id'], 'publish_at' => '2026-12-07T11:00'])->assertOk();
        $this->artisan('jobsmitra:publish-blogs')->expectsOutput('Published 0 scheduled blogs.')->assertExitCode(0);
        $second = array_replace($draft, ['title' => 'Later draft', 'revision_id' => $first['revision_id'], 'content' => 'Later']);
        $this->postJson($item.'/revisions', $second)->assertCreated();
        $this->postJson($item.'/revisions', $second)->assertConflict();
        $this->travel(31)->minutes();
        $this->artisan('jobsmitra:publish-blogs')->expectsOutput('Published 1 scheduled blogs.')->assertExitCode(0);
        $this->artisan('jobsmitra:publish-blogs')->expectsOutput('Published 0 scheduled blogs.')->assertExitCode(0);
        $html = $this->getJson($public.'/fixture-article')->assertOk()
            ->assertJsonPath('data.title', 'Fixture draft')->assertJsonPath('data.seo_title', 'Fixture SEO title')->json('data.html');
        $this->assertStringContainsString('<strong>Useful</strong>', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('href="javascript:', $html);
        $this->getJson($public.'?category=fixture-category&tag=fixture-tag')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson($item.'/history')->assertOk()->assertJsonCount(2, 'data');
        $this->assertDatabaseHas('blogs', ['slug' => 'fixture-article', 'published_revision_id' => $first['revision_id'], 'scheduled_revision_id' => null]);
        $this->assertSame(1, DB::table('blogs')->count());
        $this->postJson($item.'/publication', ['action' => 'archive'])->assertOk();
        $this->getJson($public.'/fixture-article')->assertNotFound();
    }
}
