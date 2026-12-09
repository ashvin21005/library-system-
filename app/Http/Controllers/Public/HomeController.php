<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Book;
use App\Services\SettingsService;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(SettingsService $settings): View
    {
        return view('home', [
            'featuredBooks' => Book::query()
                ->visible()
                ->withPublicCopyCounts()
                ->where('is_featured', true)
                ->with('category')
                ->orderBy('title')
                ->orderBy('id')
                ->limit(4)
                ->get(),
            'newBooks' => Book::query()
                ->visible()
                ->withPublicCopyCounts()
                ->with('category')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(4)
                ->get(),
            'announcements' => Announcement::query()
                ->published()
                ->orderByDesc('published_at')
                ->orderByDesc('id')
                ->limit(3)
                ->get(),
            'libraryHours' => $settings->all()['library_hours'],
        ]);
    }
}
