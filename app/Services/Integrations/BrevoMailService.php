<?php

namespace App\Services\Integrations;

use App\Models\IntegrationSetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class BrevoMailService
{
    private const ENDPOINT = 'https://api.brevo.com/v3';

    public function testConnection(): array
    {
        $cfg = IntegrationSetting::group('email');

        if (empty($cfg['api_key'])) {
            return ['ok' => false, 'message' => 'Konfigurasi email belum lengkap.'];
        }

        try {
            $response = Http::withHeaders(['api-key' => $cfg['api_key'], 'accept' => 'application/json'])
                ->timeout(15)
                ->get(self::ENDPOINT . '/account');
        } catch (ConnectionException $e) {
            return ['ok' => false, 'message' => 'Tidak dapat terhubung ke server Brevo.'];
        }

        if ($response->successful()) {
            return ['ok' => true, 'message' => 'Koneksi Brevo berhasil. Akun: ' . ($response->json('email') ?? '-') . '.'];
        }

        return ['ok' => false, 'message' => 'Brevo menolak permintaan: ' . ($response->json('message') ?? $response->status())];
    }

    /**
     * @param  array<int, array{email: string, name?: string}>  $to
     */
    public function send(array $to, string $subject, ?string $html, ?string $text = null): array
    {
        $cfg = IntegrationSetting::group('email');

        if (empty($cfg['api_key']) || empty($cfg['sender_email'])) {
            return ['ok' => false, 'message' => 'Konfigurasi email belum lengkap.'];
        }

        $payload = [
            'sender' => array_filter([
                'email' => $cfg['sender_email'],
                'name' => $cfg['sender_name'] ?? null,
            ]),
            'to' => $to,
            'subject' => $subject,
        ];

        if (filled($html)) {
            $payload['htmlContent'] = $html;
        } else {
            $payload['textContent'] = (string) $text;
        }

        try {
            $response = Http::withHeaders(['api-key' => $cfg['api_key'], 'accept' => 'application/json'])
                ->timeout(20)
                ->post(self::ENDPOINT . '/smtp/email', $payload);
        } catch (ConnectionException $e) {
            return ['ok' => false, 'message' => 'Tidak dapat terhubung ke server Brevo.'];
        }

        if ($response->successful()) {
            return ['ok' => true, 'message' => 'Email terkirim.'];
        }

        return ['ok' => false, 'message' => 'Gagal mengirim email: ' . ($response->json('message') ?? $response->status())];
    }
}
