@extends('layouts.dashboard')

@section('title', $shelf->exists ? 'Edit shelf' : 'Add shelf')

@section('content')
    <div class="page-heading">
        <p class="eyebrow">Inventory</p>
        <h1>{{ $shelf->exists ? 'Edit shelf' : 'Add shelf' }}</h1>
    </div>
    <section class="content-panel">
        <form
            class="inventory-form"
            method="POST"
            action="{{ $shelf->exists ? route('inventory.shelves.update', $shelf) : route('inventory.shelves.store') }}"
            data-disable-submit
        >
            @csrf
            @if ($shelf->exists)
                @method('PUT')
            @endif
            <div class="form-field">
                <label for="code">Shelf code</label>
                <input id="code" name="code" type="text" value="{{ old('code', $shelf->code) }}" maxlength="50" required @error('code') aria-invalid="true" aria-describedby="code-error" @enderror>
                @error('code')<p class="field-error" id="code-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="name">Shelf name</label>
                <input id="name" name="name" type="text" value="{{ old('name', $shelf->name) }}" maxlength="120" required @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                @error('name')<p class="field-error" id="name-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="description">Description <span class="field-hint">(optional)</span></label>
                <textarea id="description" name="description" rows="4" @error('description') aria-invalid="true" aria-describedby="description-error" @enderror>{{ old('description', $shelf->description) }}</textarea>
                @error('description')<p class="field-error" id="description-error">{{ $message }}</p>@enderror
            </div>
            <div class="action-row">
                <button class="button" type="submit">{{ $shelf->exists ? 'Save shelf' : 'Create shelf' }}</button>
                <a class="button button-secondary" href="{{ route('inventory.shelves.index') }}">Cancel</a>
            </div>
        </form>
    </section>
@endsection
