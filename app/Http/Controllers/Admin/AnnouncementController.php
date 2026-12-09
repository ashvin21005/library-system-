<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DeleteAnnouncementRequest;
use App\Http\Requests\Admin\SaveAnnouncementRequest;
use App\Models\Announcement;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Announcement::class);

        return view('admin.announcements.index', [
            'announcements' => Announcement::query()
                ->with('creator')
                ->orderByDesc('created_at')
                ->paginate(15),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Announcement::class);

        return view('admin.announcements.form', ['announcement' => new Announcement]);
    }

    public function store(SaveAnnouncementRequest $request, ActivityLogService $activityLog): RedirectResponse
    {
        $values = $request->validated();
        $publishedAt = $request->boolean('is_published') ? now() : null;

        $announcement = DB::transaction(function () use ($values, $publishedAt, $request, $activityLog): Announcement {
            $announcement = Announcement::query()->create([
                'title' => $values['title'],
                'slug' => $this->uniqueSlug($values['title']),
                'body' => $values['body'],
                'type' => $values['type'],
                'event_date' => $values['type'] === 'event' ? $values['event_date'] : null,
                'published_at' => $publishedAt,
                'created_by' => $request->user()->id,
            ]);
            $activityLog->record($request->user(), 'announcement_created', $announcement, 'Created an announcement or event.');

            return $announcement;
        });

        return redirect()->route('admin.announcements.index')
            ->with('status', "Announcement \"{$announcement->title}\" was created.");
    }

    public function edit(Announcement $announcement): View
    {
        Gate::authorize('update', $announcement);

        return view('admin.announcements.form', ['announcement' => $announcement]);
    }

    public function update(
        SaveAnnouncementRequest $request,
        Announcement $announcement,
        ActivityLogService $activityLog,
    ): RedirectResponse {
        $values = $request->validated();
        DB::transaction(function () use ($values, $request, $announcement, $activityLog): void {
            $announcement->fill([
                'title' => $values['title'],
                'body' => $values['body'],
                'type' => $values['type'],
                'event_date' => $values['type'] === 'event' ? $values['event_date'] : null,
                'published_at' => $request->boolean('is_published')
                    ? ($announcement->published_at ?? now())
                    : null,
            ])->save();
            $activityLog->record($request->user(), 'announcement_updated', $announcement, 'Updated an announcement or event.');
        });

        return redirect()->route('admin.announcements.index')
            ->with('status', "Announcement \"{$announcement->title}\" was updated.");
    }

    public function destroy(
        DeleteAnnouncementRequest $request,
        Announcement $announcement,
        ActivityLogService $activityLog,
    ): RedirectResponse {
        DB::transaction(function () use ($request, $announcement, $activityLog): void {
            $activityLog->record($request->user(), 'announcement_deleted', $announcement, 'Deleted an announcement or event.');
            $announcement->delete();
        });

        return redirect()->route('admin.announcements.index')->with('status', 'Announcement was deleted.');
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title);
        $base = $base !== '' ? $base : 'announcement';
        $slug = $base;
        $suffix = 2;

        while (Announcement::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
