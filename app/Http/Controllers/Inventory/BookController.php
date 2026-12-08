<?php

namespace App\Http\Controllers\Inventory;

use App\Enums\GradeBand;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\ArchiveBookRequest;
use App\Http\Requests\Inventory\DeleteBookRequest;
use App\Http\Requests\Inventory\SaveBookRequest;
use App\Http\Requests\Inventory\SearchBooksRequest;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class BookController extends Controller
{
    public function index(SearchBooksRequest $request): View
    {
        $books = Book::query()
            ->with('category')
            ->withCount('copies')
            ->orderByDesc('updated_at')
            ->orderByDesc('id');
        $search = $request->validated('search');

        if (is_string($search) && $search !== '') {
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

        return view('inventory.books.index', [
            'books' => $books->paginate(15)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Book::class);

        return view('inventory.books.form', [
            'book' => new Book,
            'categories' => Category::query()->orderBy('name')->get(),
            'gradeBands' => GradeBand::cases(),
        ]);
    }

    public function store(SaveBookRequest $request): RedirectResponse
    {
        $data = $request->safe()->except(['cover', 'remove_cover']);
        $data['is_featured'] = $request->boolean('is_featured');
        $newCoverPath = $request->file('cover') instanceof UploadedFile
            ? $this->storeCover($request->file('cover'))
            : null;

        if ($newCoverPath !== null) {
            $data['cover_path'] = $newCoverPath;
        }

        try {
            $book = Book::query()->create($data);
        } catch (QueryException $exception) {
            if ($newCoverPath !== null) {
                $this->deleteCover($newCoverPath);
            }

            throw $exception;
        }

        return redirect()
            ->route('inventory.books.show', $book)
            ->with('status', "Book {$book->title} created.");
    }

    public function show(Book $book): View
    {
        Gate::authorize('view', $book);
        $book->loadCount([
            'copies',
            'copies as copies_with_history_count' => static fn (Builder $copies) => $copies->whereHas('transactions'),
        ]);

        return view('inventory.books.show', [
            'book' => $book->load('category'),
        ]);
    }

    public function edit(Book $book): View
    {
        Gate::authorize('update', $book);

        return view('inventory.books.form', [
            'book' => $book,
            'categories' => Category::query()->orderBy('name')->get(),
            'gradeBands' => GradeBand::cases(),
        ]);
    }

    public function update(SaveBookRequest $request, Book $book): RedirectResponse
    {
        $data = $request->safe()->except(['cover', 'remove_cover']);
        $data['is_featured'] = $request->boolean('is_featured');
        $oldCoverPath = $book->cover_path;
        $newCoverPath = $request->file('cover') instanceof UploadedFile
            ? $this->storeCover($request->file('cover'))
            : null;

        if ($newCoverPath !== null) {
            $data['cover_path'] = $newCoverPath;
        } elseif ($request->boolean('remove_cover')) {
            $data['cover_path'] = null;
        }

        try {
            $book->update($data);
        } catch (QueryException $exception) {
            if ($newCoverPath !== null) {
                $this->deleteCover($newCoverPath);
            }

            throw $exception;
        }

        if ($oldCoverPath !== null && $oldCoverPath !== $book->cover_path) {
            $this->deleteCover($oldCoverPath);
        }

        return redirect()
            ->route('inventory.books.show', $book)
            ->with('status', "Book {$book->title} updated.");
    }

    public function archive(ArchiveBookRequest $request, Book $book): RedirectResponse
    {
        $book->forceFill(['archived_at' => now()])->save();

        return redirect()
            ->route('inventory.books.show', $book)
            ->with('status', "Book {$book->title} archived.");
    }

    public function destroy(DeleteBookRequest $request, Book $book): RedirectResponse
    {
        $coverPath = $book->cover_path;

        DB::transaction(function () use ($book): void {
            $lockedBook = Book::query()
                ->whereKey($book->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $lockedBook->copies()->lockForUpdate()->get(['id']);

            if ($lockedBook->copies()->whereHas('transactions')->exists()) {
                throw ValidationException::withMessages([
                    'book' => 'A book with loan history cannot be deleted. Archive it instead.',
                ]);
            }

            $lockedBook->copies()->delete();
            $lockedBook->delete();
        });

        if ($coverPath !== null) {
            $this->deleteCover($coverPath);
        }

        return redirect()
            ->route('inventory.books.index')
            ->with('status', 'Book deleted.');
    }

    private function storeCover(UploadedFile $cover): string
    {
        $path = $cover->store('book-covers', 'public');

        if (! is_string($path)) {
            throw new RuntimeException('The book cover could not be stored.');
        }

        return $path;
    }

    private function deleteCover(string $path): void
    {
        if (! Storage::disk('public')->delete($path)) {
            throw new RuntimeException('The previous book cover could not be deleted.');
        }
    }
}
