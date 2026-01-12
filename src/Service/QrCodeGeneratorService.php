<?php

namespace App\Service;

use App\Entity\Checkpoint;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;

class QrCodeGeneratorService
{
    public function __construct(
        private readonly string $secretKey,
        private readonly string $appBaseUrl
    ) {
    }

    /**
     * Generate a signed token for a checkpoint
     *
     * @param Checkpoint $checkpoint
     * @return string Base64 encoded token with HMAC signature
     */
    public function generateCheckpointToken(Checkpoint $checkpoint): string
    {
        $payload = [
            'checkpoint_id' => $checkpoint->getId(),
            'created_at' => time(),
        ];

        $payloadJson = json_encode($payload, JSON_THROW_ON_ERROR);
        $payloadBase64 = base64_encode($payloadJson);

        // Generate HMAC signature
        $signature = hash_hmac('sha256', $payloadBase64, $this->secretKey);

        return $payloadBase64 . '.' . $signature;
    }

    /**
     * Validate and decode a QR token
     *
     * @param string $token
     * @return array|null Returns decoded payload if valid, null otherwise
     */
    public function validateToken(string $token): ?array
    {
        // Split token into payload and signature
        $parts = explode('.', $token);
        if (count($parts) !== 2) {
            return null;
        }

        [$payloadBase64, $signature] = $parts;

        // Verify signature
        $expectedSignature = hash_hmac('sha256', $payloadBase64, $this->secretKey);
        if (!hash_equals($expectedSignature, $signature)) {
            return null;
        }

        // Decode payload
        try {
            $payloadJson = base64_decode($payloadBase64, true);
            if ($payloadJson === false) {
                return null;
            }

            $payload = json_decode($payloadJson, true, 512, JSON_THROW_ON_ERROR);

            // Validate payload structure
            if (!isset($payload['checkpoint_id'], $payload['created_at'])) {
                return null;
            }

            return $payload;
        } catch (\JsonException $e) {
            return null;
        }
    }

    /**
     * Generate validation URL for checkpoint QR code
     *
     * @param Checkpoint $checkpoint
     * @return string Full URL for QR code validation
     */
    public function generateCheckpointUrl(Checkpoint $checkpoint): string
    {
        $token = $checkpoint->getQrToken();
        if (!$token) {
            throw new \RuntimeException('Checkpoint does not have a QR token');
        }

        // URL: https://twvwebsite.osc-fr1.scalingo.io/api/patrol/checkpoint/validate/{token}
        return rtrim($this->appBaseUrl, '/') . '/api/patrol/checkpoint/validate/' . urlencode($token);
    }

    /**
     * Generate QR code image as data URI (base64)
     *
     * @param Checkpoint $checkpoint
     * @param int $size Size in pixels
     * @return string Data URI (data:image/png;base64,...)
     */
    public function generateQrCodeImage(Checkpoint $checkpoint, int $size = 300): string
    {
        // Générer l'URL complète de validation au lieu du simple token
        $validationUrl = $this->generateCheckpointUrl($checkpoint);

        $builder = new Builder(
            writer: new PngWriter(),
            data: $validationUrl,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: $size,
            margin: 10,
            roundBlockSizeMode: RoundBlockSizeMode::Margin
        );

        $result = $builder->build();

        return $result->getDataUri();
    }

    /**
     * Generate QR code as raw PNG binary (for PDF generation)
     *
     * @param Checkpoint $checkpoint
     * @param int $size Size in pixels
     * @return string Raw PNG binary
     */
    public function generateQrCodePng(Checkpoint $checkpoint, int $size = 300): string
    {
        // Générer l'URL complète de validation au lieu du simple token
        $validationUrl = $this->generateCheckpointUrl($checkpoint);

        $builder = new Builder(
            writer: new PngWriter(),
            data: $validationUrl,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: $size,
            margin: 10,
            roundBlockSizeMode: RoundBlockSizeMode::Margin
        );

        $result = $builder->build();

        return $result->getString();
    }

    /**
     * Generate and save token to checkpoint
     *
     * @param Checkpoint $checkpoint
     * @return void
     */
    public function generateAndSaveToken(Checkpoint $checkpoint): void
    {
        $token = $this->generateCheckpointToken($checkpoint);
        $checkpoint->setQrToken($token);
        $checkpoint->setQrGeneratedAt(new \DateTimeImmutable());
    }
}
