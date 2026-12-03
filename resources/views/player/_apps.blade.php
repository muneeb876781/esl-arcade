{{-- "Sign in with ESL / ZVL" buttons. Needs: $apps --}}
@if ($apps->count())
    <div class="or"><span>or</span></div>
    <div class="app-buttons">
        @foreach ($apps as $app)
            <a class="btn btn-outline" href="{{ route('player.app-login', $app) }}">@include('partials.icon', ['name' => 'link', 'size' => 16]) Sign in with {{ $app->name }}</a>
        @endforeach
    </div>
@endif
