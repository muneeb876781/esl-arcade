{{-- Plays chart. Needs $bars from GameService::playsChart(); optional $height. --}}
@php $max = max(1, max(array_column($bars, 'plays') ?: [0])); $many = count($bars) > 20; @endphp
<div class="bars {{ $many ? 'bars-many' : '' }}" @isset($height) style="height: {{ $height }}px;" @endisset role="img" aria-label="Plays per {{ strlen($bars[0]['key'] ?? '') === 7 ? 'month' : 'day' }}">
    @foreach ($bars as $bar)
        <div class="bar {{ $bar['today'] ? 'today' : '' }}" title="{{ $bar['title'] }}: {{ number_format($bar['plays']) }} plays">
            <i style="height: {{ max(2, round($bar['plays'] / $max * 100)) }}%"></i>
            {{-- long ranges: label every few bars so they don't crowd --}}
            <span>{{ $bar['today'] && !$many ? 'Today' : (!$many || $loop->first || $loop->last || $loop->index % (int) ceil(count($bars) / 10) === 0 ? $bar['label'] : '') }}</span>
        </div>
    @endforeach
</div>
