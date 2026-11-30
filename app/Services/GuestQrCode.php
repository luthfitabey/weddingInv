<?php

namespace App\Services;

use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;

class GuestQrCode
{
    public function svg(string $url): string
    {
        $qrCode = QrCode::create($url)
            ->setErrorCorrectionLevel(ErrorCorrectionLevel::High)
            ->setSize(360)
            ->setMargin(12);

        return (new SvgWriter)->write($qrCode)->getString();
    }
}
