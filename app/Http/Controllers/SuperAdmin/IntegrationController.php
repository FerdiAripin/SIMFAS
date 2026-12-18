<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\IntegrationSetting;
use App\Services\Integrations\GoogleCalendarService;
use App\Services\Integrations\BrevoMailService;
use App\Services\Integrations\WhatsAppService;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IntegrationController extends Controller
{
    public function index(): View
    {
        $groups = config('simfas.integrations');

        $stored = [];
        foreach (array_keys($groups) as $group) {
            $stored[$group] = IntegrationSetting::group($group);
        }

        return view('super-admin.integrations.index', compact('groups', 'stored'));
    }

    public function update(Request $request, string $group): RedirectResponse
    {
        $definition = config("simfas.integrations.{$group}");
        abort_unless($definition, 404);

        $stored = IntegrationSetting::group($group);
        $rules = [];

        foreach ($definition['fields'] as $key => $field) {
            $rule = $field['rules'] ?? ['string', 'max:255'];

            $alreadyStored = ! empty($field['secret']) && ! empty($stored[$key]);
            array_unshift($rule, $alreadyStored ? 'nullable' : 'required');

            if ($key === 'service_account_json') {
                $rule[] = function (string $attribute, mixed $value, Closure $fail) {
                    $json = json_decode((string) $value, true);

                    if (! is_array($json) || empty($json['client_email']) || empty($json['private_key'])) {
                        $fail('Isi JSON Service Account tidak valid (client_email atau private_key tidak ditemukan).');
                    }
                };
            }

            $rules[$key] = $rule;
        }

        $data = $request->validate($rules);

        foreach ($definition['fields'] as $key => $field) {
            $value = $data[$key] ?? null;

            if (! empty($field['secret']) && blank($value)) {
                continue;
            }

            IntegrationSetting::put($group, $key, $value);
        }

        return redirect()
            ->route('super-admin.integrations.index')
            ->with('status', 'Konfigurasi ' . $definition['label'] . ' berhasil disimpan.');
    }

    public function test(Request $request, string $group): RedirectResponse
    {
        abort_unless(array_key_exists($group, config('simfas.integrations')), 404);

        $result = match ($group) {
            'whatsapp' => $this->testWhatsApp($request),
            'google-calendar' => app(GoogleCalendarService::class)->testConnection(),
            'email' => $this->testEmail($request),
        };

        return redirect()
            ->route('super-admin.integrations.index')
            ->with('test_result', $result + ['group' => $group]);
    }

    private function testWhatsApp(Request $request): array
    {
        $data = $request->validate([
            'test_to' => ['required', 'regex:/^62[0-9]{8,13}$/'],
        ], [
            'test_to.regex' => 'Nomor harus diawali 62 tanpa tanda +, contoh: 6281234567890.',
        ]);

        $service = app(WhatsAppService::class);

        $connection = $service->testConnection();
        if (! $connection['ok']) {
            return $connection;
        }

        $sent = $service->sendText($data['test_to'], 'Halo, ini pesan tes dari SIMFAS. Integrasi WhatsApp berhasil.');

        return $sent['ok']
            ? ['ok' => true, 'message' => $connection['message'] . ' Pesan tes terkirim ke ' . $data['test_to'] . '.']
            : $sent;
    }

    private function testEmail(Request $request): array
    {
        $data = $request->validate([
            'test_to' => ['required', 'email'],
        ]);

        $service = app(BrevoMailService::class);

        $connection = $service->testConnection();
        if (! $connection['ok']) {
            return $connection;
        }

        $sent = $service->send(
            [['email' => $data['test_to']]],
            'Tes email SIMFAS',
            '<p>Halo, ini email tes dari <strong>SIMFAS</strong>. Integrasi email berhasil.</p>'
        );

        return $sent['ok']
            ? ['ok' => true, 'message' => $connection['message'] . ' Email tes terkirim ke ' . $data['test_to'] . '.']
            : $sent;
    }
}
