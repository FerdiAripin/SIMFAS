<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $logs = ActivityLog::query()
            ->when($request->filled('q'), function ($query) use ($request) {
                $keyword = $request->string('q')->toString();

                $query->where(function ($sub) use ($keyword) {
                    $sub->where('description', 'like', "%{$keyword}%")
                        ->orWhere('action', 'like', "%{$keyword}%")
                        ->orWhere('user_name', 'like', "%{$keyword}%");
                });
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('super-admin.activity-logs.index', compact('logs'));
    }
}
