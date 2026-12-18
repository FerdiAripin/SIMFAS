<?php

namespace App\Services\Integrations;

use App\Models\IntegrationSetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class WhatsAppService
{
    private const ENDPOINT = 'https://api.fonnte.com';

    public function testConnection(): array
    {
        $cfg = IntegrationSetting::group('whatsapp');

        if (empty($cfg['token'])) {
            return ['ok' => false, 'message' => 'Konfigurasi WhatsApp belum lengkap.'];
        }

        try {
            $response = Http::withHeaders(['Authorization' => $cfg['token']])
                ->timeout(15)
                ->post(self::ENDPOINT . '/device');
        } catch (ConnectionException $e) {
            return ['ok' => false, 'message' => 'Tidak dapat terhubung ke server Fonnte.'];
        }

        $json = $response->json() ?? [];

        if (! $response->successful() || ($json['status'] ?? false) !== true) {
            return ['ok' => false, 'message' => 'Fonnte menolak permintaan: ' . ($json['reason'] ?? $response->status())];
        }

        $state = $json['device_status'] ?? null;

        if ($state !== null && $state !== 'connect') {
            return ['ok' => false, 'message' => 'Token valid, tetapi device belum terhubung. Scan ulang QR di dashboard Fonnte.'];
        }

        return ['ok' => true, 'message' => 'Koneksi WhatsApp berhasil. Device: ' . ($json['device'] ?? '-') . '.'];
    }

    public function sendText(string $to, string $message): array
    {
        $cfg = IntegrationSetting::group('whatsapp');

        if (empty($cfg['token'])) {
            return ['ok' => false, 'message' => 'Konfigurasi WhatsApp belum lengkap.'];
        }

        try {
            $response = Http::withHeaders(['Authorization' => $cfg['token']])
                ->asForm()
                ->timeout(20)
                ->post(self::ENDPOINT . '/send', [
                    'target' => $to,
                    'message' => $message,
                ]);
        } catch (ConnectionException $e) {
            return ['ok' => false, 'message' => 'Tidak dapat terhubung ke server Fonnte.'];
        }

        $json = $response->json() ?? [];

        if ($response->successful() && ($json['status'] ?? false) === true) {
            return ['ok' => true, 'message' => 'Pesan terkirim.'];
        }

        return ['ok' => false, 'message' => 'Gagal mengirim pesan: ' . ($json['reason'] ?? $response->status())];
    }
}
