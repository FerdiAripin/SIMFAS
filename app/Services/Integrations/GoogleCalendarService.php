<?php

namespace App\Services\Integrations;

use App\Models\IntegrationSetting;
use Google\Auth\Credentials\ServiceAccountCredentials;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

class GoogleCalendarService
{
    private const SCOPE = 'https://www.googleapis.com/auth/calendar';

    private const ENDPOINT = 'https://www.googleapis.com/calendar/v3';

    public function testConnection(): array
    {
        $cfg = IntegrationSetting::group('google-calendar');

        if (empty($cfg['service_account_json']) || empty($cfg['calendar_id'])) {
            return ['ok' => false, 'message' => 'Konfigurasi Google Calendar belum lengkap.'];
        }

        try {
            $token = $this->accessToken(json_decode($cfg['service_account_json'], true));

            $timezone = $cfg['timezone'] ?? 'Asia/Jakarta';
            $start = Carbon::now($timezone)->addMinutes(5);
            $eventsUrl = self::ENDPOINT . '/calendars/' . rawurlencode($cfg['calendar_id']) . '/events';

            $created = Http::withToken($token)
                ->acceptJson()
                ->timeout(20)
                ->post($eventsUrl, [
                    'summary' => 'Tes koneksi SIMFAS',
                    'start' => ['dateTime' => $start->toRfc3339String(), 'timeZone' => $timezone],
                    'end' => ['dateTime' => $start->copy()->addMinutes(15)->toRfc3339String(), 'timeZone' => $timezone],
                ]);

            if (! $created->successful()) {
                return [
                    'ok' => false,
                    'message' => 'Google menolak permintaan: ' . ($created->json('error.message') ?? $created->status()),
                ];
            }

            Http::withToken($token)->timeout(20)->delete($eventsUrl . '/' . $created->json('id'));

            return ['ok' => true, 'message' => 'Koneksi Google Calendar berhasil. Event tes dibuat lalu dihapus.'];
        } catch (ConnectionException $e) {
            return ['ok' => false, 'message' => 'Tidak dapat terhubung ke server Google.'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'Gagal terhubung ke Google Calendar: ' . $e->getMessage()];
        }
    }

    private function accessToken(array $serviceAccount): string
    {
        $credentials = new ServiceAccountCredentials(self::SCOPE, $serviceAccount);
        $token = $credentials->fetchAuthToken();

        if (empty($token['access_token'])) {
            throw new \RuntimeException('Gagal mendapatkan access token dari Google.');
        }

        return $token['access_token'];
    }
}
