{{--
| Date filter for admin pages. Needs $range from Controller::dateRange().
| Own form by default (keeps the page's other filters); $inline = true puts the fields inside a filter form that's already there.
--}}
@php $inline = $inline ?? false; $custom = $range['range'] === 'custom'; @endphp
@unless ($inline)
<form method="GET" class="filters date-filter">
    @foreach (request()->except(['range', 'from', 'to', 'page']) as $key => $value)
        @if (is_string($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
    @endforeach
@endunless
    <select name="range" aria-label="Dates" data-date-range>
        @foreach (\App\Http\Controllers\Controller::DATE_RANGES as $key => $name)
            <option value="{{ $key }}" @selected($range['range'] === $key)>{{ $name }}</option>
        @endforeach
    </select>
    <span class="date-custom" @unless ($custom) hidden @endunless>
        <input type="date" name="from" value="{{ $range['from'] }}" max="{{ now()->toDateString() }}" aria-label="From" @unless ($custom) disabled @endunless>
        <span class="muted">to</span>
        <input type="date" name="to" value="{{ $range['to'] }}" max="{{ now()->toDateString() }}" aria-label="To" @unless ($custom) disabled @endunless>
    </span>
@unless ($inline)
    <button class="btn btn-soft" type="submit">Apply</button>
</form>
@endunless
