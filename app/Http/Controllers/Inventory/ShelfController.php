<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\DeleteShelfRequest;
use App\Http\Requests\Inventory\SaveShelfRequest;
use App\Models\Shelf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ShelfController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Shelf::class);

        return view('inventory.shelves.index', [
            'shelves' => Shelf::query()
                ->withCount('copies')
                ->orderBy('code')
                ->paginate(15),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Shelf::class);

        return view('inventory.shelves.form', ['shelf' => new Shelf]);
    }

    public function store(SaveShelfRequest $request): RedirectResponse
    {
        $shelf = Shelf::query()->create($request->validated());

        return redirect()
            ->route('inventory.shelves.index')
            ->with('status', "Shelf {$shelf->code} created.");
    }

    public function edit(Shelf $shelf): View
    {
        Gate::authorize('update', $shelf);

        return view('inventory.shelves.form', compact('shelf'));
    }

    public function update(SaveShelfRequest $request, Shelf $shelf): RedirectResponse
    {
        $shelf->update($request->validated());

        return redirect()
            ->route('inventory.shelves.index')
            ->with('status', "Shelf {$shelf->code} updated.");
    }

    public function destroy(DeleteShelfRequest $request, Shelf $shelf): RedirectResponse
    {
        $shelf->delete();

        return redirect()
            ->route('inventory.shelves.index')
            ->with('status', "Shelf {$shelf->code} deleted. Assigned copies no longer have a shelf.");
    }
}
