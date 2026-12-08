@extends('layouts.dashboard')

@section('title', $category->exists ? 'Edit category' : 'Add category')

@section('content')
    <div class="page-heading">
        <p class="eyebrow">Inventory</p>
        <h1>{{ $category->exists ? 'Edit category' : 'Add category' }}</h1>
    </div>
    <section class="content-panel">
        <form
            class="inventory-form"
            method="POST"
            action="{{ $category->exists ? route('inventory.categories.update', $category) : route('inventory.categories.store') }}"
            data-disable-submit
        >
            @csrf
            @if ($category->exists)
                @method('PUT')
            @endif
            <div class="form-field">
                <label for="name">Category name</label>
                <input id="name" name="name" type="text" value="{{ old('name', $category->name) }}" maxlength="120" required @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                @error('name')<p class="field-error" id="name-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="description">Description <span class="field-hint">(optional)</span></label>
                <textarea id="description" name="description" rows="4" @error('description') aria-invalid="true" aria-describedby="description-error" @enderror>{{ old('description', $category->description) }}</textarea>
                @error('description')<p class="field-error" id="description-error">{{ $message }}</p>@enderror
            </div>
            <div class="action-row">
                <button class="button" type="submit">{{ $category->exists ? 'Save category' : 'Create category' }}</button>
                <a class="button button-secondary" href="{{ route('inventory.categories.index') }}">Cancel</a>
            </div>
        </form>
    </section>
@endsection
