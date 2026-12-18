<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\ActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StaffAuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.staff-login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate('staff');

        $request->session()->regenerate();

        ActivityLog::record('staff.login', 'Login ke sistem');

        return redirect()->intended(route('dashboard', absolute: false));
    }
}
