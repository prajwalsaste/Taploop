<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PwaController extends Controller
{
    /**
     * Serve a dynamic W3C Web App Manifest at root scope so installed PWAs stay
     * seamlessly inside standalone mode across /b/{slug}, /t/{token}, /customer/auth, and /wallet.
     */
    public function manifest(Request $request): JsonResponse
    {
        $slug = trim((string) $request->query('business', ''));
        $tenant = null;

        if ($slug !== '') {
            $tenant = Tenant::query()
                ->where('slug', $slug)
                ->where('status', 'active')
                ->where('is_published', true)
                ->first();
        }

        if ($tenant) {
            $palette = $tenant->derivePalette();
            $startQuery = ['source' => 'pwa'];

            $branchCode = trim((string) $request->query('branch', ''));
            if ($branchCode !== '') {
                $validBranch = Branch::withoutGlobalScope('tenant')
                    ->where('tenant_id', $tenant->id)
                    ->where('code', $branchCode)
                    ->where('is_active', true)
                    ->exists();
                if ($validBranch) {
                    $startQuery['branch'] = $branchCode;
                }
            }

            $basePath = '/b/' . $tenant->slug;
            $payload = [
                'id' => $basePath,
                'name' => $tenant->name . ' — TapLoop',
                'short_name' => trim(Str::limit($tenant->name, 15, '')) ?: 'TapLoop',
                'description' => $tenant->tagline ?: "{$tenant->name} digital menu, loyalty rewards, and guest experience.",
                'start_url' => $basePath . '?' . http_build_query($startQuery),
                'scope' => '/',
                'display' => 'standalone',
                'display_override' => ['standalone', 'minimal-ui'],
                'orientation' => 'portrait-primary',
                'background_color' => $palette['canvas'] ?? '#F8F5EF',
                'theme_color' => $palette['primary'] ?? '#292420',
                'categories' => ['food', 'lifestyle', 'shopping'],
                'shortcuts' => [
                    [
                        'name' => 'View Menu',
                        'short_name' => 'Menu',
                        'url' => $basePath . '?' . http_build_query($startQuery + ['screen' => 'menu']),
                        'icons' => [['src' => '/pwa/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png']],
                    ],
                    [
                        'name' => 'Earn Rewards',
                        'short_name' => 'Rewards',
                        'url' => $basePath . '?' . http_build_query($startQuery + ['screen' => 'rewards']),
                        'icons' => [['src' => '/pwa/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png']],
                    ],
                    [
                        'name' => 'Guest Wi-Fi',
                        'short_name' => 'Wi-Fi',
                        'url' => $basePath . '?' . http_build_query($startQuery + ['screen' => 'wifi']),
                        'icons' => [['src' => '/pwa/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png']],
                    ],
                ],
                'icons' => $this->pwaIcons(),
            ];
        } else {
            $payload = [
                'id' => '/wallet',
                'name' => 'TapLoop Hospitality Wallet',
                'short_name' => 'TapLoop',
                'description' => 'Digital loyalty stamp cards, menus, and hospitality guest experiences.',
                'start_url' => '/wallet?source=pwa',
                'scope' => '/',
                'display' => 'standalone',
                'display_override' => ['standalone', 'minimal-ui'],
                'orientation' => 'portrait-primary',
                'background_color' => '#F8F5EF',
                'theme_color' => '#292420',
                'categories' => ['lifestyle', 'shopping'],
                'icons' => $this->pwaIcons(),
            ];
        }

        return response()
            ->json($payload, 200, [], JSON_UNESCAPED_SLASHES)
            ->header('Content-Type', 'application/manifest+json; charset=utf-8')
            ->header('Cache-Control', 'public, max-age=300');
    }

    /**
     * Serve official Apple Universal Links & App Clip invocation metadata without
     * fabricating credentials or simulating native Apple App Clips in PHP.
     */
    public function appleAppSiteAssociation(): JsonResponse
    {
        $cfg = config('taploop.integrations.apple_app_clips', []);
        $enabled = (bool) ($cfg['enabled'] ?? false);
        $teamId = trim((string) ($cfg['team_id'] ?? ''));
        $clipBundle = trim((string) ($cfg['bundle_id'] ?? ''));
        $appBundle = trim((string) ($cfg['app_bundle_id'] ?? ''));

        $formatAppId = static function (string $bundle) use ($teamId): ?string {
            if ($bundle === '') {
                return null;
            }
            if (preg_match('/^[A-Z0-9]{10}\./', $bundle) === 1) {
                return $bundle;
            }

            return $teamId !== '' ? "{$teamId}.{$bundle}" : null;
        };

        $clipAppId = $enabled ? $formatAppId($clipBundle) : null;
        $fullAppId = $enabled ? $formatAppId($appBundle) : null;

        $appClips = $clipAppId ? [$clipAppId] : [];
        $appLinkDetails = [];

        if ($fullAppId) {
            $appLinkDetails[] = [
                'appIDs' => [$fullAppId],
                'components' => [
                    ['/' => '/b/*', 'comment' => 'Business storefront NFC/QR experience'],
                    ['/' => '/t/*', 'comment' => 'Physical NFC tag or QR standee resolution'],
                    ['/' => '/join/*', 'comment' => 'Direct loyalty enrollment link'],
                ],
            ];
        }

        $payload = [
            'applinks' => [
                'details' => $appLinkDetails,
            ],
            'appclips' => [
                'apps' => $appClips,
            ],
        ];

        return response()
            ->json($payload, 200, [], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)
            ->header('Content-Type', 'application/json; charset=utf-8')
            ->header('Cache-Control', 'public, max-age=300')
            ->header('X-TapLoop-AppClip-Status', $clipAppId ? 'configured' : 'unconfigured');
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function pwaIcons(): array
    {
        return [
            [
                'src' => '/pwa/icon-192.png',
                'sizes' => '192x192',
                'type' => 'image/png',
                'purpose' => 'any',
            ],
            [
                'src' => '/pwa/icon-512.png',
                'sizes' => '512x512',
                'type' => 'image/png',
                'purpose' => 'any',
            ],
            [
                'src' => '/pwa/icon-maskable-192.png',
                'sizes' => '192x192',
                'type' => 'image/png',
                'purpose' => 'maskable',
            ],
            [
                'src' => '/pwa/icon-maskable-512.png',
                'sizes' => '512x512',
                'type' => 'image/png',
                'purpose' => 'maskable',
            ],
            [
                'src' => '/pwa/icon.svg',
                'sizes' => '512x512',
                'type' => 'image/svg+xml',
                'purpose' => 'any',
            ],
        ];
    }
}
