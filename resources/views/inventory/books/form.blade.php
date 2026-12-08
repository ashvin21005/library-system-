@extends('layouts.dashboard')

@section('title', $book->exists ? 'Edit book' : 'Add book')

@section('content')
    <div class="page-heading">
        <p class="eyebrow">Inventory</p>
        <h1>{{ $book->exists ? 'Edit book' : 'Add book' }}</h1>
    </div>
    <section class="content-panel">
        <form
            class="inventory-form"
            method="POST"
            action="{{ $book->exists ? route('inventory.books.update', $book) : route('inventory.books.store') }}"
            enctype="multipart/form-data"
            data-disable-submit
        >
            @csrf
            @if ($book->exists)
                @method('PUT')
            @endif
            <div class="form-field">
                <label for="title">Title</label>
                <input id="title" name="title" type="text" value="{{ old('title', $book->title) }}" maxlength="255" required @error('title') aria-invalid="true" aria-describedby="title-error" @enderror>
                @error('title')<p class="field-error" id="title-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="subtitle">Subtitle <span class="field-hint">(optional)</span></label>
                <input id="subtitle" name="subtitle" type="text" value="{{ old('subtitle', $book->subtitle) }}" maxlength="255" @error('subtitle') aria-invalid="true" aria-describedby="subtitle-error" @enderror>
                @error('subtitle')<p class="field-error" id="subtitle-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="author">Author</label>
                <input id="author" name="author" type="text" value="{{ old('author', $book->author) }}" maxlength="255" required @error('author') aria-invalid="true" aria-describedby="author-error" @enderror>
                @error('author')<p class="field-error" id="author-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="isbn">ISBN <span class="field-hint">(optional; hyphens are removed)</span></label>
                <input id="isbn" name="isbn" type="text" value="{{ old('isbn', $book->isbn) }}" maxlength="20" @error('isbn') aria-invalid="true" aria-describedby="isbn-error" @enderror>
                @error('isbn')<p class="field-error" id="isbn-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="category_id">Category</label>
                <select id="category_id" name="category_id" required @error('category_id') aria-invalid="true" aria-describedby="category-error" @enderror>
                    <option value="">Choose a category</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) old('category_id', $book->category_id) === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                @error('category_id')<p class="field-error" id="category-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="grade_band">Grade band</label>
                <select id="grade_band" name="grade_band" required @error('grade_band') aria-invalid="true" aria-describedby="grade-band-error" @enderror>
                    <option value="">Choose a grade band</option>
                    @foreach ($gradeBands as $gradeBand)
                        <option value="{{ $gradeBand->value }}" @selected(old('grade_band', $book->grade_band?->value) === $gradeBand->value)>{{ str_replace('_', ' ', ucfirst($gradeBand->value)) }}</option>
                    @endforeach
                </select>
                @error('grade_band')<p class="field-error" id="grade-band-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="publisher">Publisher <span class="field-hint">(optional)</span></label>
                <input id="publisher" name="publisher" type="text" value="{{ old('publisher', $book->publisher) }}" maxlength="255" @error('publisher') aria-invalid="true" aria-describedby="publisher-error" @enderror>
                @error('publisher')<p class="field-error" id="publisher-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="published_year">Published year <span class="field-hint">(optional)</span></label>
                <input id="published_year" name="published_year" type="number" min="1000" max="9999" value="{{ old('published_year', $book->published_year) }}" @error('published_year') aria-invalid="true" aria-describedby="published-year-error" @enderror>
                @error('published_year')<p class="field-error" id="published-year-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="synopsis">Synopsis <span class="field-hint">(optional)</span></label>
                <textarea id="synopsis" name="synopsis" rows="6" @error('synopsis') aria-invalid="true" aria-describedby="synopsis-error" @enderror>{{ old('synopsis', $book->synopsis) }}</textarea>
                @error('synopsis')<p class="field-error" id="synopsis-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="cover">Cover image <span class="field-hint">(JPG, PNG or WebP, up to 4 MB)</span></label>
                <input id="cover" name="cover" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" @error('cover') aria-invalid="true" aria-describedby="cover-error" @enderror>
                @error('cover')<p class="field-error" id="cover-error">{{ $message }}</p>@enderror
                @if ($book->cover_path)
                    <div class="action-row">
                        <x-book-cover :book="$book" />
                        <label class="checkbox-field" for="remove_cover">
                            <input id="remove_cover" name="remove_cover" type="checkbox" value="1" @checked(old('remove_cover'))>
                            Remove the current cover
                        </label>
                    </div>
                    @error('remove_cover')<p class="field-error">{{ $message }}</p>@enderror
                @endif
            </div>
            <div class="form-field">
                <label class="checkbox-field" for="is_featured">
                    <input id="is_featured" name="is_featured" type="checkbox" value="1" @checked((bool) old('is_featured', $book->is_featured))>
                    Feature this book
                </label>
                @error('is_featured')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div class="action-row">
                <button class="button" type="submit">{{ $book->exists ? 'Save book' : 'Create book' }}</button>
                <a class="button button-secondary" href="{{ $book->exists ? route('inventory.books.show', $book) : route('inventory.books.index') }}">Cancel</a>
            </div>
        </form>
    </section>
@endsection
