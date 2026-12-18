<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LogSuperAdminActivity
{
    private const HIDDEN = [
        'password',
        'password_confirmation',
        'access_token',
        'api_key',
        'service_account_json',
    ];

    private const LABELS = [
        'super-admin.users.store' => 'Menambah pengguna',
        'super-admin.users.update' => 'Mengubah pengguna',
        'super-admin.users.destroy' => 'Menghapus pengguna permanen',
        'super-admin.roles.update' => 'Mengubah permission role',
        'super-admin.permissions.store' => 'Menambah permission',
        'super-admin.permissions.destroy' => 'Menghapus permission',
        'super-admin.integrations.update' => 'Menyimpan konfigurasi integrasi',
        'super-admin.integrations.test' => 'Menguji koneksi integrasi',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (
            in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)
            || ! $request->user()
            || $response->getStatusCode() >= 400
            || $request->session()->has('errors')
        ) {
            return $response;
        }

        $route = $request->route();
        $routeName = (string) $route?->getName();
        $subject = collect($route?->parameters() ?? [])->first(fn($parameter) => $parameter instanceof Model);

        $input = collect($request->except(['_token', '_method', '_group']))
            ->map(fn($value, $key) => in_array($key, self::HIDDEN, true) ? '[disembunyikan]' : $value)
            ->all();

        ActivityLog::record(
            $routeName,
            self::LABELS[$routeName] ?? $routeName,
            ['input' => $input],
            $subject
        );

        return $response;
    }
}
