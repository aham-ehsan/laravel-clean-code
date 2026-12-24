<h1>{{ __('library.report.title') }}</h1>

<form method="get">
    <input type="date" name="from" value="{{ $filters['from'] }}">
    <input type="date" name="to" value="{{ $filters['to'] }}">
    <label><input type="checkbox" name="open_only" value="1" @checked($filters['open_only'])> {{ __('library.report.open_only') }}</label>
    <button type="submit">{{ __('library.report.show') }}</button>
</form>

<p>{{ __('library.report.summary', $summary) }}</p>

<table>
    <thead>
        <tr>
            @foreach (__('library.report.columns') as $column)
                <th>{{ $column }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @foreach ($loans as $loan)
            <tr>
                <td>{{ $loan->book->title }}</td>
                <td>{{ $loan->borrower }}</td>
                <td>{{ $loan->created_at->toDateString() }}</td>
                <td>{{ $loan->returned_at?->toDateString() }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

<a href="{{ route('library.reports.loans.export', $filters) }}">{{ __('library.report.export') }}</a>
