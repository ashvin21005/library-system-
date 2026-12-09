<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Book;
use App\Models\Setting;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $libraryHours = Setting::query()->where('key', 'library_hours')->value('value');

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
            'libraryHours' => is_string($libraryHours) && trim($libraryHours) !== ''
                ? $libraryHours
                : '[Library Hours]',
        ]);
    }
}
