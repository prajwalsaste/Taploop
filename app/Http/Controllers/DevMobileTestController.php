<?php

namespace App\Http\Controllers;

use App\Models\QrCode;
use App\Services\QrCodeService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DevMobileTestController extends Controller
{
    public function show(Request $request, QrCodeService $qrService): View
    {
        abort_unless(app()->environment('local'), 404);

        $lanIp = trim((string) $request->query('lan', ''));
        if ($lanIp === '' || ! filter_var($lanIp, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $lanIp = $this->detectLocalLanIp() ?? '192.168.1.3';
        }

        $port = $request->getPort() ?: 8000;
        $lanBase = "http://{$lanIp}:{$port}";

        $sampleTag = QrCode::withoutGlobalScope('tenant')->where('is_active', true)->first();
        $tagPath = $sampleTag ? "/t/{$sampleTag->token}" : '/b/verve-roasters';

        $targets = [
            [
                'title' => 'Verve Roasters Storefront',
                'subtitle' => 'Guest mobile hub (Menu, Loyalty CTA, Wi-Fi, Feedback)',
                'url' => "{$lanBase}/b/verve-roasters",
                'qr' => $qrService->svgDataUri("{$lanBase}/b/verve-roasters"),
            ],
            [
                'title' => 'NFC / QR Table Tag',
                'subtitle' => 'Simulates table QR/NFC scan & increments Tag Visits',
                'url' => "{$lanBase}{$tagPath}",
                'qr' => $qrService->svgDataUri("{$lanBase}{$tagPath}"),
            ],
            [
                'title' => 'Azure Grand Hotel Guest Hub',
                'subtitle' => 'Concierge timings & stay-verified room requests',
                'url' => "{$lanBase}/b/azure-grand-hotel",
                'qr' => $qrService->svgDataUri("{$lanBase}/b/azure-grand-hotel"),
            ],
            [
                'title' => 'Staff Counter POS Scanner',
                'subtitle' => 'Login & stamp/redeem counter console',
                'url' => "{$lanBase}/staff/scanner",
                'qr' => $qrService->svgDataUri("{$lanBase}/staff/scanner"),
            ],
        ];

        return view('dev.mobile-testing', compact('lanIp', 'port', 'lanBase', 'targets'));
    }

    private function detectLocalLanIp(): ?string
    {
        $hostIp = @gethostbyname(gethostname());
        if (is_string($hostIp) && filter_var($hostIp, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && ! str_starts_with($hostIp, '127.')) {
            return $hostIp;
        }

        return null;
    }
}

