{{-- TNZ Play logo: dark letters on light theme, light letters on dark theme. Needs: $height (px) --}}
<img class="logo-img logo-on-light" src="{{ asset('images/tnz-play-logo-light.svg') }}" alt="{{ config('gamehub.brand_title') }}" style="height: {{ $height ?? 28 }}px" width="{{ round(($height ?? 28) * 6.56) }}" height="{{ $height ?? 28 }}">
<img class="logo-img logo-on-dark" src="{{ asset('images/tnz-play-logo-dark.svg') }}" alt="" aria-hidden="true" style="height: {{ $height ?? 28 }}px" width="{{ round(($height ?? 28) * 6.56) }}" height="{{ $height ?? 28 }}">
