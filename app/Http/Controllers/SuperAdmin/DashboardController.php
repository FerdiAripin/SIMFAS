<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $roles = Role::withCount('users')->orderBy('id')->get();

        return view('super-admin.dashboard', compact('roles'));
    }
}
