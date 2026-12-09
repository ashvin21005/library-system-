<?php

namespace App\Http\Controllers\Public;

use App\Enums\CopyStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Public\CatalogSearchRequest;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function index(CatalogSearchRequest $request): View
    {
        $filters = $request->validated();
        $books = Book::query()
            ->visible()
            ->with('category')
            ->withPublicCopyCounts();
        $search = $filters['q'] ?? '';

        if ($search !== '') {
            $pattern = '%'.addcslashes($search, '\\%_').'%';
            $books->where(function (Builder $query) use ($pattern): void {
                $query->where('title', 'like', $pattern)
                    ->orWhere('author', 'like', $pattern)
                    ->orWhere('isbn', 'like', $pattern)
                    ->orWhereHas('copies', static function (Builder $copies) use ($pattern): void {
                        $copies->where('accession_number', 'like', $pattern);
                    });
            });
        }

        if (isset($filters['category_id'])) {
            $books->where('category_id', $filters['category_id']);
        }

        if (isset($filters['grade_band'])) {
            $books->where('grade_band', $filters['grade_band']);
        }

        if (($filters['availability'] ?? 'all') === 'available') {
            $books->whereHas('copies', static fn (Builder $copies): Builder => $copies
                ->where('status', CopyStatus::Available));
        }

        $sort = $filters['sort'] ?? 'newest';
        match ($sort) {
            'title' => $books->orderBy('title')->orderBy('id'),
            'author' => $books->orderBy('author')->orderBy('title')->orderBy('id'),
            'availability' => $books->orderByDesc('available_copies_count')->orderBy('title')->orderBy('id'),
            default => $books->orderByDesc('created_at')->orderByDesc('id'),
        };

        return view('catalog.index', [
            'books' => $books->paginate(12)->withQueryString(),
            'categories' => Category::query()->orderBy('name')->get(),
            'filters' => [
                'q' => $search,
                'category_id' => $filters['category_id'] ?? '',
                'grade_band' => $filters['grade_band'] ?? '',
                'availability' => $filters['availability'] ?? 'all',
                'sort' => $sort,
            ],
        ]);
    }

    public function show(Book $book): View
    {
        $book = Book::query()
            ->visible()
            ->with('category')
            ->withPublicCopyCounts()
            ->whereKey($book->getKey())
            ->firstOrFail();
        $book->setRelation(
            'copies',
            $book->copies()
                ->where('status', CopyStatus::Available)
                ->with('shelf')
                ->orderBy('accession_number')
                ->get(),
        );

        return view('catalog.show', compact('book'));
    }
}
