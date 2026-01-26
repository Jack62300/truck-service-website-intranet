<?php

namespace App\Service;

use App\Entity\EmergencyQrCode;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;

class EmergencyQrCodeService
{
    public function __construct(
        private readonly string $secretKey,
        private readonly string $appBaseUrl
    ) {
    }

    /**
     * Generate a signed token for an emergency QR code
     */
    public function generateToken(EmergencyQrCode $qrCode): string
    {
        $payload = [
            'emergency_qr_id' => $qrCode->getId(),
            'created_at' => time(),
            'type' => 'emergency',
        ];

        $payloadJson = json_encode($payload, JSON_THROW_ON_ERROR);
        $payloadBase64 = base64_encode($payloadJson);
        $signature = hash_hmac('sha256', $payloadBase64, $this->secretKey);

        return $payloadBase64 . '.' . $signature;
    }

    /**
     * Validate and decode a QR token
     *
     * @return array|null Returns decoded payload if valid, null otherwise
     */
    public function validateToken(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 2) {
            return null;
        }

        [$payloadBase64, $signature] = $parts;

        $expectedSignature = hash_hmac('sha256', $payloadBase64, $this->secretKey);
        if (!hash_equals($expectedSignature, $signature)) {
            return null;
        }

        try {
            $payloadJson = base64_decode($payloadBase64, true);
            if ($payloadJson === false) {
                return null;
            }

            $payload = json_decode($payloadJson, true, 512, JSON_THROW_ON_ERROR);

            if (!isset($payload['emergency_qr_id'], $payload['type']) || $payload['type'] !== 'emergency') {
                return null;
            }

            return $payload;
        } catch (\JsonException $e) {
            return null;
        }
    }

    /**
     * Generate URL for emergency QR code trigger
     */
    public function generateUrl(EmergencyQrCode $qrCode): string
    {
        $token = $qrCode->getToken();
        if (!$token) {
            throw new \RuntimeException('QR Code does not have a token');
        }

        return rtrim($this->appBaseUrl, '/') . '/api/emergency/trigger/' . urlencode($token);
    }

    /**
     * Generate QR code image as data URI (base64)
     */
    public function generateQrCodeImage(EmergencyQrCode $qrCode, int $size = 300): string
    {
        $url = $this->generateUrl($qrCode);

        $builder = new Builder(
            writer: new PngWriter(),
            data: $url,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: $size,
            margin: 10,
            roundBlockSizeMode: RoundBlockSizeMode::Margin
        );

        return $builder->build()->getDataUri();
    }

    /**
     * Generate QR code as raw PNG binary (for PDF generation)
     */
    public function generateQrCodePng(EmergencyQrCode $qrCode, int $size = 300): string
    {
        $url = $this->generateUrl($qrCode);

        $builder = new Builder(
            writer: new PngWriter(),
            data: $url,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: $size,
            margin: 10,
            roundBlockSizeMode: RoundBlockSizeMode::Margin
        );

        return $builder->build()->getString();
    }

    /**
     * Generate and save token to QR code
     */
    public function generateAndSaveToken(EmergencyQrCode $qrCode): void
    {
        $token = $this->generateToken($qrCode);
        $qrCode->setToken($token);
    }
}
