@extends('layouts.public')

@section('title', 'Borrowing rules')
@section('description', 'Borrowing limits, loan periods and renewal rules for the school library.')

@section('content')
    <article class="content-panel public-prose">
        <p class="eyebrow">Library policies</p>
        <h1>Borrowing rules</h1>
        <p>These limits are set by the school library. Ask library staff if you need help with a loan.</p>
        <dl class="policy-list">
            <dt>Student borrowing limit</dt>
            <dd>{{ $studentLimit }} {{ \Illuminate\Support\Str::plural('book', $studentLimit) }} at a time</dd>
            <dt>Student loan period</dt>
            <dd>{{ $studentLoanDays }} {{ \Illuminate\Support\Str::plural('day', $studentLoanDays) }}</dd>
            <dt>Teacher borrowing limit</dt>
            <dd>{{ $teacherLimit }} {{ \Illuminate\Support\Str::plural('book', $teacherLimit) }} at a time</dd>
            <dt>Teacher loan period</dt>
            <dd>{{ $teacherLoanDays }} {{ \Illuminate\Support\Str::plural('day', $teacherLoanDays) }}</dd>
            <dt>Renewals</dt>
            <dd>Each loan may be renewed up to {{ $maximumRenewals }} {{ \Illuminate\Support\Str::plural('time', $maximumRenewals) }} when it is not overdue.</dd>
            <dt>Overdue books</dt>
            <dd>{{ $blocksOverdue ? 'A borrower with an overdue book cannot borrow another book until it is returned.' : 'An overdue book does not prevent borrowing another book.' }}</dd>
            @if ($finePerOverdueDay > 0)
                <dt>Fine per overdue day</dt>
                <dd>PHP {{ number_format($finePerOverdueDay, 2) }}</dd>
            @endif
            <dt>Library hours</dt>
            <dd>{{ $settings['library_hours'] }}</dd>
        </dl>
        <p>Due dates that fall on a weekend move to the next Monday. A book due today is not overdue until the next day.</p>
    </article>
@endsection
