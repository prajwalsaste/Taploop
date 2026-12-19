<?php

namespace App\Services;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class QrCodeService
{
    public function svgDataUri(string $payload, string $darkColor = '#0F172A'): string
    {
        $options = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'outputBase64' => true,
            'eccLevel' => EccLevel::M,
            'addQuietzone' => true,
            'quietzoneSize' => 2,
            'svgUseFillAttributes' => true,
            'drawLightModules' => true,
            'bgColor' => '#FFFFFF',
            'moduleValues' => [
                1536 => $darkColor, // M_DATA_DARK
                2048 => $darkColor, // M_FINDER_DARK
                2560 => $darkColor, // M_FINDER_DOT
                1024 => $darkColor, // M_ALIGNMENT_DARK
                512 => $darkColor,  // M_TIMING_DARK
                3072 => $darkColor, // M_FORMAT_DARK
                3584 => $darkColor, // M_VERSION_DARK
                4096 => $darkColor, // M_DARKMODULE
            ],
        ]);

        return (new QRCode($options))->render($payload);
    }

    public function rawSvg(string $payload): string
    {
        $options = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'outputBase64' => false,
            'eccLevel' => EccLevel::M,
            'addQuietzone' => true,
            'quietzoneSize' => 2,
            'svgUseFillAttributes' => true,
            'drawLightModules' => true,
            'bgColor' => '#FFFFFF',
        ]);

        return (new QRCode($options))->render($payload);
    }
}
