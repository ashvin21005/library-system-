<section class="error-panel" aria-labelledby="error-heading">
    <p class="eyebrow">Error {{ $code }}</p>
    <h1 id="error-heading">{{ $title }}</h1>
    <p>{{ $message }}</p>
    <a class="button" href="{{ route('home') }}">Go to home</a>
</section>
