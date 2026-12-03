{{-- 1 Your number -> 2 Code. Needs: $step (1 or 2), $label (e.g. "Jazz number") --}}
<ol class="auth-steps" aria-label="Sign in steps">
    <li class="{{ $step === 1 ? 'on' : 'done' }}" @if ($step === 1) aria-current="step" @endif>
        <span class="as-dot">@if ($step > 1)@include('partials.icon', ['name' => 'check', 'size' => 14])@else 1 @endif</span>{{ $label }}
    </li>
    <li class="{{ $step === 2 ? 'on' : '' }}" @if ($step === 2) aria-current="step" @endif>
        <span class="as-dot">2</span>Code
    </li>
</ol>
