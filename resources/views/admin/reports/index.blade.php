@extends('layouts.dashboard')

@section('title', 'Reports')

@section('content')
    <div class="page-heading">
        <p class="eyebrow">Library management</p>
        <h1>Reports</h1>
        <p>Review circulation and inventory activity. Staff can view and print; CSV downloads are Admin-only.</p>
    </div>
    <section class="report-cards" aria-label="Available reports">
        @foreach ([
            'most-borrowed' => ['Most borrowed books', 'See titles with the highest number of recorded loans.'],
            'overdue' => ['Overdue loans', 'Review open loans past their due date.'],
            'circulation' => ['Circulation by date', 'Compare loans issued and returned over a date range.'],
            'inventory' => ['Inventory summary', 'Count titles, physical copies and available copies by category.'],
        ] as $key => [$title, $description])
            <a class="report-card" href="{{ route('reports.show', $key) }}">
                <h2>{{ $title }}</h2>
                <p>{{ $description }}</p>
                <span class="text-link">Open report</span>
            </a>
        @endforeach
    </section>
@endsection
