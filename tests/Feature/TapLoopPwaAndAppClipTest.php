<?php

namespace Tests\Feature;

use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class TapLoopPwaAndAppClipTest extends TestCase
{
    use RefreshDatabase;

    public function test_pwa_static_assets_and_manifest_are_properly_configured(): void
    {
        $this->seed();

        foreach ([
            'sw.js',
            'offline.html',
            'pwa/icon.svg',
            'pwa/maskable-icon.svg',
            'pwa/icon-192.png',
            'pwa/icon-512.png',
            'pwa/icon-maskable-192.png',
            'pwa/icon-maskable-512.png',
            'pwa/apple-touch-icon.png',
        ] as $asset) {
            $this->assertFileExists(public_path($asset));
        }

        // Default wallet manifest
        $res = $this->get('/manifest.webmanifest');
        $res->assertOk();
        $res->assertHeader('Content-Type', 'application/manifest+json; charset=utf-8');
        $res->assertJson([
            'id' => '/wallet',
            'display' => 'standalone',
            'scope' => '/',
            'start_url' => '/wallet?source=pwa',
            'background_color' => '#F8F5EF',
        ]);

        // Business-branded manifest with valid branch
        $verve = $this->get('/manifest.webmanifest?business=verve-roasters&branch=MIDT');
        $verve->assertOk();
        $verve->assertJson([
            'id' => '/b/verve-roasters',
            'name' => 'Verve Roasters — TapLoop',
            'display' => 'standalone',
            'scope' => '/',
            'start_url' => '/b/verve-roasters?source=pwa&branch=MIDT',
            'theme_color' => '#0F172A',
        ]);

        $icons = collect($verve->json('icons'));
        $this->assertTrue($icons->contains(fn ($i) => ($i['purpose'] ?? '') === 'maskable' && ($i['sizes'] ?? '') === '512x512'));
        $this->assertTrue($icons->contains(fn ($i) => ($i['purpose'] ?? '') === 'any' && ($i['sizes'] ?? '') === '192x192'));
    }

    public function test_manifest_does_not_leak_unpublished_or_suspended_tenants(): void
    {
        $this->seed();

        $tenant = Tenant::where('slug', 'verve-roasters')->firstOrFail();
        $tenant->update(['is_published' => false]);

        $res = $this->get('/manifest.webmanifest?business=verve-roasters');
        $res->assertOk();
        $res->assertJson([
            'id' => '/wallet',
            'name' => 'TapLoop Hospitality Wallet',
            'start_url' => '/wallet?source=pwa',
        ]);
        $this->assertStringNotContainsString('Verve Roasters', $res->getContent());
    }

    public function test_service_worker_bypasses_sensitive_routes_and_never_caches_html(): void
    {
        $sw = file_get_contents(public_path('sw.js'));
        $this->assertIsString($sw);

        foreach (['/wallet', '/customer', '/staff', '/admin', '/app', '/login', '/join', '/t/'] as $prefix) {
            $this->assertStringContainsString("'{$prefix}'", $sw);
        }

        $this->assertStringContainsString("request.method !== 'GET'", $sw);
        $this->assertStringContainsString("request.mode === 'navigate'", $sw);
        $this->assertStringContainsString("caches.match('/offline.html')", $sw);

        $offline = file_get_contents(public_path('offline.html'));
        $this->assertIsString($offline);
        $this->assertStringContainsString('100dvh', $offline);
        $this->assertStringNotContainsString('TL-', $offline);
        $this->assertStringNotContainsString('RWD-', $offline);
    }

    public function test_storefront_includes_full_viewport_pwa_meta_and_security_headers(): void
    {
        $this->seed();

        $res = $this->get('/b/verve-roasters?track=0');
        $res->assertOk();
        $res->assertSee('viewport-fit=cover', false);
        $res->assertSee('/manifest.webmanifest?business=verve-roasters', false);
        $res->assertSee('tl-dvh-shell', false);
        $res->assertSee('apple-touch-icon.png', false);
        $res->assertDontSee('app-clip-bundle-id', false);

        $csp = (string) $res->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("manifest-src 'self'", $csp);
        $this->assertStringContainsString("worker-src 'self'", $csp);
    }

    public function test_apple_app_site_association_respects_configuration_without_simulation(): void
    {
        // Unconfigured default: serves clean JSON with empty details/apps and unconfigured status header
        $unconfigured = $this->get('/.well-known/apple-app-site-association');
        $unconfigured->assertOk();
        $unconfigured->assertHeader('X-TapLoop-AppClip-Status', 'unconfigured');
        $unconfigured->assertJson([
            'applinks' => ['details' => []],
            'appclips' => ['apps' => []],
        ]);

        $rootAlias = $this->get('/apple-app-site-association');
        $rootAlias->assertOk();

        // Configured: exposes real Universal Link & App Clip components
        Config::set('taploop.integrations.apple_app_clips', [
            'name' => 'Apple App Clips',
            'enabled' => true,
            'team_id' => 'ABC123DEF4',
            'bundle_id' => 'com.taploop.hospitality.Clip',
            'app_bundle_id' => 'com.taploop.hospitality',
            'ios_app_id' => '6500000001',
            'display_card' => true,
        ]);

        $configured = $this->get('/.well-known/apple-app-site-association');
        $configured->assertOk();
        $configured->assertHeader('X-TapLoop-AppClip-Status', 'configured');
        $configured->assertJsonPath('appclips.apps.0', 'ABC123DEF4.com.taploop.hospitality.Clip');
        $configured->assertJsonPath('applinks.details.0.appIDs.0', 'ABC123DEF4.com.taploop.hospitality');

        $this->seed();
        $page = $this->get('/b/verve-roasters?track=0');
        $page->assertOk();
        $page->assertSee('app-clip-bundle-id=com.taploop.hospitality.Clip', false);
        $page->assertSee('app-clip-display=card', false);
    }
}
