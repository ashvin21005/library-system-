@extends('layouts.print')

@section('title', $data['title'])

@section('content')
    <header class="print-heading">
        <p class="eyebrow">San Isidro Elementary School Library</p>
        <h1>{{ $data['title'] }}</h1>
        @if (isset($from, $to))
            <p>Report period: {{ \Illuminate\Support\Carbon::parse($from)->format('M j, Y') }} to {{ \Illuminate\Support\Carbon::parse($to)->format('M j, Y') }}</p>
        @endif
    </header>
    <table class="inventory-table print-table">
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
                <tr><td colspan="{{ count($data['headings']) }}">No records match this report.</td></tr>
            @endforelse
        </tbody>
    </table>
    <p class="print-note">Use your browser's print command to print or save this report as a PDF.</p>
@endsection
