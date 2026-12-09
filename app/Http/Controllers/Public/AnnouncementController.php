<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(): View
    {
        return $this->listing('announcement');
    }

    public function events(): View
    {
        return $this->listing('event');
    }

    public function show(Announcement $announcement): View
    {
        return $this->showPublished($announcement, 'announcement');
    }

    public function showEvent(Announcement $announcement): View
    {
        return $this->showPublished($announcement, 'event');
    }

    private function listing(string $type): View
    {
        $announcements = Announcement::query()
            ->published()
            ->where('type', $type);

        if ($type === 'event') {
            $announcements->orderBy('event_date')->orderByDesc('published_at');
        } else {
            $announcements->orderByDesc('published_at');
        }

        return view('announcements.index', [
            'announcements' => $announcements
                ->orderByDesc('id')
                ->paginate(10)
                ->withQueryString(),
            'type' => $type,
        ]);
    }

    private function showPublished(Announcement $announcement, string $type): View
    {
        $publishedAnnouncement = Announcement::query()
            ->published()
            ->whereKey($announcement->getKey())
            ->where('type', $type)
            ->firstOrFail();

        return view('announcements.show', [
            'announcement' => $publishedAnnouncement,
        ]);
    }
}
