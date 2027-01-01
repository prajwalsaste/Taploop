<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Tenant;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class TapLoopRailwayDeploymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_returns_database_status_without_creating_session_rows(): void
    {
        $response = $this->get('/health');

        $response->assertOk();
        $response->assertJson([
            'status' => 'ok',
            'database' => 'connected',
        ]);
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        // Stateless probe must never pollute the database sessions table
        if (DB::getSchemaBuilder()->hasTable('sessions')) {
            $this->assertSame(0, DB::table('sessions')->count());
        }
    }

    public function test_trusted_proxies_honor_forwarded_https_headers(): void
    {
        $response = $this->withHeaders([
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'taploop.up.railway.app',
            'X-Forwarded-For' => '203.0.113.45',
        ])->get('/health');

        $response->assertOk();
        $this->assertTrue(request()->isSecure());
        $this->assertSame('203.0.113.45', request()->ip());
    }

    public function test_dev_preview_routes_and_dev_otp_are_disabled_in_production(): void
    {
        $this->seed();
        $originalEnv = app()['env'];
        app()['env'] = 'production';

        try {
            $this->get('/dev/design-preview')->assertStatus(404);
            $this->get('/dev/design-preview/v4')->assertStatus(404);
            $this->get('/dev/mobile-testing')->assertStatus(404);

            $this->expectException(RuntimeException::class);
            config(['taploop.otp.transport' => 'dev']);
            app(OtpService::class)->resolveTransport();
        } finally {
            app()['env'] = $originalEnv;
        }
    }

    public function test_merchant_media_upload_uses_portable_public_storage_urls(): void
    {
        $this->seed();
        Storage::fake('public');

        $owner = User::where('email', 'maya@ververoasters.com')->firstOrFail();
        $tenant = Tenant::where('slug', 'verve-roasters')->firstOrFail();
        $this->assertSame(UserRole::BusinessOwner, $owner->role);

        $logo = UploadedFile::fake()->image('brand-logo.png', 256, 256);

        $res = $this->actingAs($owner)->put('/app/experience', [
            'name' => $tenant->name,
            'tagline' => $tenant->tagline,
            'primary_color' => '#0F172A',
            'accent_color' => '#10B981',
            'logo_file' => $logo,
            'action' => 'save_draft',
        ]);

        $res->assertRedirect();
        $tenant->refresh();
        $this->assertStringStartsWith('/storage/tenants/' . $tenant->id . '/branding/', (string) $tenant->logo_url);
        $relative = str_replace('/storage/', '', (string) $tenant->logo_url);
        Storage::disk('public')->assertExists($relative);
    }

    public function test_railway_deployment_artifacts_and_lean_package_manifest_exist(): void
    {
        foreach ([
            'Dockerfile',
            '.dockerignore',
            '.nvmrc',
            'railway.toml',
            'RAILWAY_DEPLOYMENT.md',
            'docker/php.ini',
            'docker/nginx.conf.template',
            'docker/entrypoint.sh',
        ] as $file) {
            $this->assertFileExists(base_path($file));
        }

        $pkg = json_decode((string) file_get_contents(base_path('package.json')), true);
        $this->assertIsArray($pkg);
        $this->assertArrayNotHasKey('playwright-core', $pkg['devDependencies'] ?? []);
        $this->assertArrayNotHasKey('playwright-core', $pkg['dependencies'] ?? []);
        $this->assertArrayHasKey('vite', $pkg['devDependencies'] ?? []);

        $composer = json_decode((string) file_get_contents(base_path('composer.json')), true);
        $this->assertStringContainsString('8.4', $composer['require']['php'] ?? '');

        $dbCfg = (string) file_get_contents(config_path('database.php'));
        $this->assertStringContainsString('MYSQLHOST', $dbCfg);
        $this->assertStringContainsString('MYSQL_URL', $dbCfg);
    }
}
