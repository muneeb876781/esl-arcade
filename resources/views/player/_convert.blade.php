{{--
| Convert credits into an app's coins: "You send 100 credits -> You get 10 ESL coins".
| Needs: $convertApps, $wallet, $linked. Submitting shows the "sending" pop-up (player/_convert-modals).
--}}
<section class="convert-hero" id="convert" aria-labelledby="convert-title">
    <div class="cv-top">
        <div>
            <h2 id="convert-title">{{ $convertApps->count() === 1 ? 'Convert to ' . $convertApps->first()->coin_name : 'Turn credits into coins' }}</h2>
            <p class="muted">Your credits go to {{ $convertApps->count() === 1 ? 'your ' . $convertApps->first()->name . ' account' : 'the app you pick' }}. It takes a few seconds.</p>
        </div>
        <span class="cv-balance">@include('partials.icon', ['name' => 'coin', 'size' => 18]) <b>{{ number_format($wallet->credits) }}</b> credits</span>
    </div>

    @error('convert')<div class="form-error" role="alert">{{ $message }}</div>@enderror

    @foreach ($convertApps as $app)
        @php
            $identity = $linked->get($app->id);
            $step = $app->creditStep();
            $max = intdiv($wallet->credits, $step) * $step;                 // only whole steps of the rate
            $start = old('credits', $max >= $app->min_credits ? $max : $app->min_credits);
            $short = $wallet->credits < $app->min_credits;
            $needsOtp = $app->otp_on_convert || !$identity;
        @endphp
        <form method="POST" action="{{ route('account.convert', $app) }}" class="convert-card cv {{ $short ? 'is-short' : '' }}"
              data-rate-credits="{{ $app->rate_credits }}" data-rate-coins="{{ $app->rate_coins }}" data-step="{{ $step }}" data-coin="{{ $app->coin_name }}"
              data-min="{{ $app->min_credits }}" data-balance="{{ $wallet->credits }}" data-app="{{ $app->name }}"
              data-otp="{{ $needsOtp ? 1 : 0 }}">
            @csrf
            @if ($convertApps->count() > 1)
                <div class="cv-app"><b>{{ $app->name }}</b><span class="muted">{{ number_format($app->rate_credits) }} credits = {{ number_format($app->rate_coins) }} {{ $app->coin_name }}</span></div>
            @endif

            @unless ($short)
            <div class="cv-flow" aria-live="polite">
                <div class="cv-side">
                    <span class="cv-label">You send</span>
                    <span class="cv-amount">@include('partials.icon', ['name' => 'coin', 'size' => 26]) <b data-send>{{ number_format($short ? 0 : $start) }}</b></span>
                    <span class="cv-unit">credits</span>
                </div>
                <div class="cv-arrow" aria-hidden="true"><span></span><span></span><span></span>@include('partials.icon', ['name' => 'next', 'size' => 22])</div>
                <div class="cv-side cv-get">
                    <span class="cv-label">You get</span>
                    <span class="cv-amount"><b data-get>0</b></span>
                    <span class="cv-unit">{{ $app->coin_name }} on {{ $app->name }}</span>
                </div>
            </div>
            @endunless

            @if ($short)
                <div class="cv-locked">
                    <span>Earn <b>{{ number_format($app->min_credits - $wallet->credits) }}</b> more {{ Str::plural('credit', $app->min_credits - $wallet->credits) }} to convert. The minimum is {{ number_format($app->min_credits) }}.</span>
                    <span class="progress"><span style="width: {{ $app->min_credits ? min(100, (int) floor($wallet->credits / $app->min_credits * 100)) : 0 }}%"></span></span>
                    <a class="btn btn-primary" href="{{ route('home') }}">Play to earn</a>
                </div>
            @else
                <div class="cv-controls">
                    <label for="cc-{{ $app->getRouteKey() }}" class="sr-only">Credits to convert</label>
                    <input type="range" class="cv-range" min="{{ $app->min_credits }}" max="{{ max($app->min_credits, $max) }}" step="{{ $step }}" value="{{ $start }}" aria-hidden="true" tabindex="-1">
                    <div class="cv-row">
                        <input type="number" id="cc-{{ $app->getRouteKey() }}" name="credits" min="{{ $app->min_credits }}" max="{{ $wallet->credits }}" step="1" value="{{ $start }}" required>
                        <div class="cv-chips">
                            <button type="button" data-pick="min">Min</button>
                            <button type="button" data-pick="half">Half</button>
                            <button type="button" data-pick="max">All</button>
                        </div>
                    </div>
                    @if (!$identity)
                        <label for="cid-{{ $app->getRouteKey() }}">Your {{ $app->name }} {{ $app->identifier_label }}</label>
                        <input type="text" id="cid-{{ $app->getRouteKey() }}" name="identifier" maxlength="150" required inputmode="tel" autocomplete="off" placeholder="03XX XXXXXXX">
                    @endif
                    <button class="btn btn-primary btn-lg btn-block cv-submit" type="submit">Convert</button>
                    <span class="field-hint">
                        @if ($identity) To {{ $identity->identifier }} · @endif
                        Minimum {{ number_format($app->min_credits) }}{{ $app->max_credits_day ? ' · up to ' . number_format($app->max_credits_day) . ' a day' : '' }}
                        @if ($needsOtp) · {{ $app->name }} texts you a code to confirm @endif
                    </span>
                </div>
            @endif
        </form>
    @endforeach
</section>
