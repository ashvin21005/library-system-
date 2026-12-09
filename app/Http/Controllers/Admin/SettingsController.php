<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveLibrarySettingsRequest;
use App\Models\Setting;
use App\Services\ActivityLogService;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(SettingsService $settings): View
    {
        Gate::authorize('viewAny', Setting::class);

        return view('admin.settings.edit', ['settings' => $settings->all()]);
    }

    public function update(
        SaveLibrarySettingsRequest $request,
        SettingsService $settings,
        ActivityLogService $activityLog,
    ): RedirectResponse {
        $values = array_map(static fn (mixed $value): string => (string) $value, $request->validated());
        $values['block_overdue_loans'] = $request->boolean('block_overdue_loans') ? '1' : '0';
        DB::transaction(function () use ($settings, $values, $request, $activityLog): void {
            $settings->update($values);
            $activityLog->record($request->user(), 'settings_updated', null, 'Updated library settings.');
        });

        return redirect()->route('admin.settings.edit')->with('status', 'Library settings were saved.');
    }
}
