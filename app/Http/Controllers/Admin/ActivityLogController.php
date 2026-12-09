<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', ActivityLog::class);

        return view('admin.activity-log.index', [
            'activityLogs' => ActivityLog::query()
                ->with('user')
                ->orderByDesc('created_at')
                ->paginate(30),
        ]);
    }
}
