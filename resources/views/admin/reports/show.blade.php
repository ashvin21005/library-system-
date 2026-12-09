@extends('layouts.dashboard')

@section('title', $data['title'])

@section('content')
    <div class="page-heading">
        <p class="eyebrow"><a href="{{ route('reports.index') }}">Reports</a></p>
        <h1>{{ $data['title'] }}</h1>
    </div>
    <section class="content-panel">
        @if ($report === 'circulation')
            <form class="inventory-toolbar report-filter" method="GET" action="{{ route('reports.show', $report) }}">
                <div class="form-field">
                    <label for="from">From</label>
                    <input id="from" name="from" type="date" value="{{ old('from', $from) }}" required @error('from') aria-invalid="true" aria-describedby="from-error" @enderror>
                    @error('from')<p class="field-error" id="from-error">{{ $message }}</p>@enderror
                </div>
                <div class="form-field">
                    <label for="to">To</label>
                    <input id="to" name="to" type="date" value="{{ old('to', $to) }}" required @error('to') aria-invalid="true" aria-describedby="to-error" @enderror>
                    @error('to')<p class="field-error" id="to-error">{{ $message }}</p>@enderror
                </div>
                <button class="button button-secondary" type="submit">Update report</button>
            </form>
        @endif
        <div class="report-actions">
            <a class="button button-secondary" href="{{ route('reports.print', ['report' => $report, 'from' => $from, 'to' => $to]) }}">Print view</a>
            @can('export-reports')
                <a class="button button-secondary" href="{{ route('reports.csv', ['report' => $report, 'from' => $from, 'to' => $to]) }}">Download CSV</a>
            @endcan
        </div>
        <div class="table-scroll" role="region" aria-label="{{ $data['title'] }} data" tabindex="0">
            <table class="inventory-table">
                <thead>
                    <tr>
                        @foreach ($data['headings'] as $heading)
                            <th scope="col">{{ $heading }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($data['rows'] as $row)
                        <tr>
                            @foreach ($row as $value)
                                <td>{{ $value }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($data['headings']) }}"><span class="empty-state">No records match this report.</span></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
