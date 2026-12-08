<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\DeleteCategoryRequest;
use App\Http\Requests\Inventory\SaveCategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Category::class);

        return view('inventory.categories.index', [
            'categories' => Category::query()
                ->withCount('books')
                ->orderBy('name')
                ->paginate(15),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Category::class);

        return view('inventory.categories.form', ['category' => new Category]);
    }

    public function store(SaveCategoryRequest $request): RedirectResponse
    {
        $category = Category::query()->create($request->validated());

        return redirect()
            ->route('inventory.categories.index')
            ->with('status', "Category {$category->name} created.");
    }

    public function edit(Category $category): View
    {
        Gate::authorize('update', $category);

        return view('inventory.categories.form', compact('category'));
    }

    public function update(SaveCategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($request->validated());

        return redirect()
            ->route('inventory.categories.index')
            ->with('status', "Category {$category->name} updated.");
    }

    public function destroy(DeleteCategoryRequest $request, Category $category): RedirectResponse
    {
        DB::transaction(function () use ($category): void {
            $lockedCategory = Category::query()
                ->whereKey($category->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedCategory->books()->exists()) {
                throw ValidationException::withMessages([
                    'category' => 'Categories assigned to books cannot be deleted.',
                ]);
            }

            $lockedCategory->delete();
        });

        return redirect()
            ->route('inventory.categories.index')
            ->with('status', "Category {$category->name} deleted.");
    }
}
