<?php

namespace App\Support;

use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Support\Facades\Storage;
use Picqer\Barcode\BarcodeGeneratorPNG;

class QrBarcodeService
{
    public function generateQrPng(string $payload, string $path): string
    {
        $writer = new PngWriter;
        $result = $writer->write(new QrCode($payload));
        Storage::disk('public')->put($path, $result->getString());

        return $path;
    }

    public function generateBarcodePng(string $value, string $path): string
    {
        $generator = new BarcodeGeneratorPNG;
        $png = $generator->getBarcode($value, $generator::TYPE_CODE_128, 2, 60);
        Storage::disk('public')->put($path, $png);

        return $path;
    }

    public function generatePatientCodes(string $patientNo): array
    {
        $base = 'patients/'.$patientNo;

        return [
            'qr_code_path' => $this->generateQrPng($patientNo, $base.'/qr.png'),
            'barcode_path' => $this->generateBarcodePng($patientNo, $base.'/barcode.png'),
        ];
    }
}
