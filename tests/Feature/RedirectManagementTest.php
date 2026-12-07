<?php

namespace Tests\Feature;

use App\Filament\Resources\RedirectResource\Pages\CreateRedirect;
use App\Filament\Resources\RedirectResource\Pages\EditRedirect;
use App\Filament\Resources\RedirectResource\Pages\ListRedirects;
use App\Models\Redirect;
use App\Models\User;
use App\Services\HtaccessRedirectSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class RedirectManagementTest extends TestCase
{
    use RefreshDatabase;

    private string $temporaryDirectory;

    private string $htaccessPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->temporaryDirectory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'maverick-redirects-'.Str::uuid();
        mkdir($this->temporaryDirectory, 0777, true);
        $this->htaccessPath = $this->temporaryDirectory.DIRECTORY_SEPARATOR.'.htaccess';
        file_put_contents($this->htaccessPath, "RewriteEngine On\n# BEGIN MANAGED SEO REDIRECTS\n# END MANAGED SEO REDIRECTS\nRewriteRule ^ index.php [L]\n");

        app()->instance(
            HtaccessRedirectSynchronizer::class,
            new HtaccessRedirectSynchronizer($this->htaccessPath, $this->htaccessPath.'.lock'),
        );
    }

    protected function tearDown(): void
    {
        foreach ([$this->htaccessPath, $this->htaccessPath.'.lock'] as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }

        if (is_dir($this->temporaryDirectory)) {
            rmdir($this->temporaryDirectory);
        }

        parent::tearDown();
    }

    public function test_admin_can_create_normalized_redirect_and_sync_only_managed_block(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        file_put_contents($this->htaccessPath, str_replace(
            'RewriteRule ^ index.php [L]',
            "RewriteRule ^old-page/?$ /legacy-target [R=301,L,NC]\nRewriteRule ^ index.php [L]",
            file_get_contents($this->htaccessPath),
        ));

        Livewire::actingAs($admin)
            ->test(CreateRedirect::class)
            ->fillForm([
                'source_path' => '/Old-Page/',
                'destination_path' => 'New-Page',
            ])
            ->call('create')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('redirects', [
            'source_path' => '/old-page',
            'destination_path' => '/new-page',
        ]);

        $contents = file_get_contents($this->htaccessPath);
        $this->assertStringContainsString("RewriteCond %{REQUEST_METHOD} ^(GET|HEAD)$ [NC]\nRewriteRule ^old\\-page/?$ /new-page [R=301,L,NC]", $contents);
        $this->assertStringContainsString('RewriteRule ^ index.php [L]', $contents);
        $this->assertStringNotContainsString('/legacy-target', $contents);
    }

    public function test_admin_can_edit_redirect_and_resynchronize_the_managed_rule(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $redirect = Redirect::query()->create([
            'source_path' => '/old-page',
            'destination_path' => '/previous-target',
        ]);
        file_put_contents($this->htaccessPath, str_replace(
            'RewriteRule ^ index.php [L]',
            "RewriteRule ^old-page/?$ /previous-target [R=301,L,NC]\nRewriteRule ^ index.php [L]",
            file_get_contents($this->htaccessPath),
        ));

        Livewire::actingAs($admin)
            ->test(EditRedirect::class, ['record' => $redirect->getRouteKey()])
            ->fillForm([
                'source_path' => '/renamed-page',
                'destination_path' => '/updated-target',
            ])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('redirects', [
            'id' => $redirect->id,
            'source_path' => '/renamed-page',
            'destination_path' => '/updated-target',
        ]);
        $contents = file_get_contents($this->htaccessPath);
        $this->assertStringContainsString('RewriteRule ^renamed\\-page/?$ /updated-target [R=301,L,NC]', $contents);
        $this->assertStringNotContainsString('RewriteRule ^old-page/?$', $contents);
        $this->assertStringNotContainsString('/previous-target', $contents);
    }

    public function test_deleting_redirect_removes_rule_from_managed_block(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $redirect = Redirect::query()->create([
            'source_path' => '/old-page',
            'destination_path' => '/new-page',
        ]);
        file_put_contents($this->htaccessPath, str_replace(
            'RewriteRule ^ index.php [L]',
            "RewriteRule ^old-page/?$ /new-page [R=301,L,NC]\nRewriteRule ^ index.php [L]",
            file_get_contents($this->htaccessPath),
        ));
        app(HtaccessRedirectSynchronizer::class)->synchronize();

        Livewire::actingAs($admin)
            ->test(ListRedirects::class)
            ->callTableAction('delete', $redirect)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('redirects', ['id' => $redirect->id]);
        $contents = file_get_contents($this->htaccessPath);
        $this->assertStringNotContainsString('old\\-page', $contents);
        $this->assertStringNotContainsString('RewriteRule ^old-page/?$', $contents);
        $this->assertStringContainsString('# BEGIN MANAGED SEO REDIRECTS', $contents);
    }

    public function test_duplicate_paths_self_redirects_and_cycles_are_rejected(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        Redirect::query()->create([
            'source_path' => '/existing',
            'destination_path' => '/target',
        ]);

        Livewire::actingAs($admin)
            ->test(CreateRedirect::class)
            ->fillForm([
                'source_path' => '/EXISTING/',
                'destination_path' => '/elsewhere',
            ])
            ->call('create')
            ->assertHasErrors(['source_path']);

        Livewire::actingAs($admin)
            ->test(CreateRedirect::class)
            ->fillForm([
                'source_path' => '/target',
                'destination_path' => '/existing',
            ])
            ->call('create')
            ->assertHasErrors(['destination_path']);

        Livewire::actingAs($admin)
            ->test(CreateRedirect::class)
            ->fillForm([
                'source_path' => '/self',
                'destination_path' => '/SELF/',
            ])
            ->call('create')
            ->assertHasErrors(['destination_path']);
    }

    public function test_unsafe_paths_are_rejected_before_apache_rules_are_generated(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        try {
            app(HtaccessRedirectSynchronizer::class)->normalizePath("/old\nRewriteRule ^.*$ /attacker");
            $this->fail('Expected control characters to be rejected.');
        } catch (RuntimeException) {
            // Expected: control characters cannot enter generated rewrite rules.
        }

        $component = Livewire::actingAs($admin)
            ->test(CreateRedirect::class)
            ->fillForm([
                'source_path' => '/old?rewrite=1',
                'destination_path' => '/safe-target',
            ]);
        $this->assertSame('/old?rewrite=1', $component->get('data.source_path'));
        $component->call('create')->assertHasErrors(['data.source_path']);

        Livewire::actingAs($admin)
            ->test(CreateRedirect::class)
            ->fillForm([
                'source_path' => '/safe-source',
                'destination_path' => 'https://example.test/target',
            ])
            ->call('create')
            ->assertHasErrors(['data.destination_path']);

        $this->assertSame(
            "RewriteEngine On\n# BEGIN MANAGED SEO REDIRECTS\n# END MANAGED SEO REDIRECTS\nRewriteRule ^ index.php [L]\n",
            file_get_contents($this->htaccessPath),
        );
    }

    public function test_non_admin_cannot_access_redirect_manager(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $this->actingAs($user)
            ->get('/admin/redirects')
            ->assertForbidden();
    }

    public function test_sync_button_imports_without_writing_the_tracked_file(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $contents = "RewriteEngine On\nRewriteRule ^legacy/?$ /current [R=301,L,NC]\n";
        file_put_contents($this->htaccessPath, $contents);

        Livewire::actingAs($admin)
            ->test(ListRedirects::class)
            ->callAction('import')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('redirects', [
            'source_path' => '/legacy',
            'destination_path' => '/current',
        ]);
        $this->assertSame($contents, file_get_contents($this->htaccessPath));
    }

    public function test_sync_imports_supported_rules_idempotently_and_preserves_conflicts_and_file(): void
    {
        Redirect::query()->create([
            'source_path' => '/already-matched',
            'destination_path' => '/same-target',
        ]);
        Redirect::query()->create([
            'source_path' => '/conflicting-source',
            'destination_path' => '/database-target',
        ]);

        $contents = "RewriteEngine On\n"
            ."RewriteRule ^new\\-source/?$ /new-target [R=301,L,NC]\n"
            ."RewriteRule ^already-matched/?$ /same-target [R=301,L,NC]\n"
            ."RewriteRule ^conflicting-source/?$ /file-target [R=301,L,NC]\n"
            ."RewriteRule ^dynamic/([^/]+)/?$ /$1 [R=301,L,NC]\n"
            ."RewriteRule ^query/?$ /target?mode=old [R=301,L,NC]\n"
            ."RewriteRule ^external/?$ https://example.test/target [R=301,L,NC]\n"
            ."RewriteRule ^ index.php [L]\n";
        file_put_contents($this->htaccessPath, $contents);

        $sync = app(HtaccessRedirectSynchronizer::class);
        $first = $sync->importFromHtaccess();
        $second = $sync->importFromHtaccess();

        $this->assertSame(['imported' => 1, 'matched' => 1, 'conflicts' => 1, 'unsupported' => 3], $first);
        $this->assertSame(['imported' => 0, 'matched' => 2, 'conflicts' => 1, 'unsupported' => 3], $second);
        $this->assertDatabaseHas('redirects', [
            'source_path' => '/new-source',
            'destination_path' => '/new-target',
        ]);
        $this->assertDatabaseHas('redirects', [
            'source_path' => '/conflicting-source',
            'destination_path' => '/database-target',
        ]);
        $this->assertDatabaseMissing('redirects', ['source_path' => '/dynamic/item']);
        $this->assertSame($contents, file_get_contents($this->htaccessPath));
    }

    public function test_sync_refuses_to_modify_file_when_managed_markers_are_invalid(): void
    {
        file_put_contents($this->htaccessPath, "RewriteEngine On\n# BEGIN MANAGED SEO REDIRECTS\n");
        Redirect::query()->create([
            'source_path' => '/old-page',
            'destination_path' => '/new-page',
        ]);

        try {
            app(HtaccessRedirectSynchronizer::class)->synchronize();
            $this->fail('Expected a marker validation exception.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('markers', $exception->getMessage());
        }

        $this->assertSame("RewriteEngine On\n# BEGIN MANAGED SEO REDIRECTS\n", file_get_contents($this->htaccessPath));
    }
}
