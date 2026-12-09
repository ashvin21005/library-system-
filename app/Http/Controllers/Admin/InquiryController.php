<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MarkInquiryReadRequest;
use App\Models\Inquiry;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InquiryController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Inquiry::class);

        return view('admin.inquiries.index', [
            'inquiries' => Inquiry::query()
                ->orderByRaw('read_at IS NOT NULL')
                ->orderByDesc('created_at')
                ->paginate(20),
        ]);
    }

    public function show(Inquiry $inquiry): View
    {
        Gate::authorize('view', $inquiry);

        return view('admin.inquiries.show', ['inquiry' => $inquiry]);
    }

    public function markRead(
        MarkInquiryReadRequest $request,
        Inquiry $inquiry,
        ActivityLogService $activityLog,
    ): RedirectResponse {
        DB::transaction(function () use ($request, $inquiry, $activityLog): void {
            if ($inquiry->read_at === null) {
                $inquiry->forceFill(['read_at' => now()])->save();
                $activityLog->record($request->user(), 'inquiry_marked_read', $inquiry, 'Marked a contact inquiry as read.');
            }
        });

        return redirect()->route('admin.inquiries.show', $inquiry)->with('status', 'Inquiry marked as read.');
    }
}
