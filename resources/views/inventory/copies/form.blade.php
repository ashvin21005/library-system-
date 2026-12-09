@extends('layouts.dashboard')

@section('title', $copy->exists ? 'Edit copy' : 'Add copy')

@section('content')
    <div class="page-heading">
        <p class="eyebrow">Inventory</p>
        <h1>{{ $copy->exists ? 'Edit copy' : 'Add copy' }}</h1>
        <p><a href="{{ route('inventory.books.show', $book) }}">{{ $book->title }}</a></p>
    </div>
    <section class="content-panel">
        <form
            class="inventory-form"
            method="POST"
            action="{{ $copy->exists ? route('inventory.books.copies.update', [$book, $copy]) : route('inventory.books.copies.store', $book) }}"
            data-disable-submit
        >
            @csrf
            @if ($copy->exists)
                @method('PUT')
            @endif
            <div class="form-field">
                <label for="accession_number">Accession number</label>
                <input id="accession_number" name="accession_number" type="text" value="{{ old('accession_number', $copy->accession_number) }}" maxlength="100" required @error('accession_number') aria-invalid="true" aria-describedby="accession-error" @enderror>
                @error('accession_number')<p class="field-error" id="accession-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="shelf_id">Shelf <span class="field-hint">(optional)</span></label>
                <select id="shelf_id" name="shelf_id" @error('shelf_id') aria-invalid="true" aria-describedby="shelf-error" @enderror>
                    <option value="">No shelf assigned</option>
                    @foreach ($shelves as $shelf)
                        <option value="{{ $shelf->id }}" @selected((string) old('shelf_id', $copy->shelf_id) === (string) $shelf->id)>{{ $shelf->code }} - {{ $shelf->name }}</option>
                    @endforeach
                </select>
                @error('shelf_id')<p class="field-error" id="shelf-error">{{ $message }}</p>@enderror
            </div>
            @if ($copy->exists)
                <div class="form-field">
                    <label for="status">Copy status</label>
                    @if (in_array($copy->status, [\App\Enums\CopyStatus::Borrowed, \App\Enums\CopyStatus::Lost], true))
                        <p id="status"><span class="status-badge status-{{ $copy->status->value }}">{{ ucfirst($copy->status->value) }}</span> Status is managed by circulation.</p>
                    @else
                        <select id="status" name="status" @error('status') aria-invalid="true" aria-describedby="status-error" @enderror>
                            @foreach ($statuses as $status)
                                <option value="{{ $status->value }}" @selected(old('status', $copy->status->value) === $status->value)>{{ ucfirst($status->value) }}</option>
                            @endforeach
                        </select>
                        @error('status')<p class="field-error" id="status-error">{{ $message }}</p>@enderror
                    @endif
                </div>
            @else
                <p class="field-hint">New copies start as available. Circulation updates borrowed status.</p>
            @endif
            <div class="form-field">
                <label for="condition_notes">Condition notes <span class="field-hint">(optional)</span></label>
                <textarea id="condition_notes" name="condition_notes" rows="4" @error('condition_notes') aria-invalid="true" aria-describedby="condition-error" @enderror>{{ old('condition_notes', $copy->condition_notes) }}</textarea>
                @error('condition_notes')<p class="field-error" id="condition-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="acquired_at">Acquired date <span class="field-hint">(optional)</span></label>
                <input id="acquired_at" name="acquired_at" type="date" value="{{ old('acquired_at', $copy->acquired_at?->format('Y-m-d')) }}" @error('acquired_at') aria-invalid="true" aria-describedby="acquired-error" @enderror>
                @error('acquired_at')<p class="field-error" id="acquired-error">{{ $message }}</p>@enderror
            </div>
            <div class="action-row">
                <button class="button" type="submit">{{ $copy->exists ? 'Save copy' : 'Create copy' }}</button>
                <a class="button button-secondary" href="{{ route('inventory.books.copies.index', $book) }}">Cancel</a>
            </div>
        </form>
    </section>
@endsection
