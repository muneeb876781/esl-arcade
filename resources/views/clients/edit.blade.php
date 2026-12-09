@extends('layouts.admin')

@section('title', 'Edit ' . $client->name)

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $client->name }}</h1>
        <p>Game access for this key, and how this app’s players sign in and convert credits.</p>
    </div>
</div>

<form method="POST" action="{{ route('clients.update', $client) }}" enctype="multipart/form-data">
    @csrf
    @method('PUT')

    <div class="panel">
        <h2>App</h2>
        <div class="row">
            <div>
                <label for="name">App name</label>
                <input type="text" id="name" name="name" value="{{ old('name', $client->name) }}" required>
            </div>
            <div>
                <label for="allowed_origins">Allowed websites</label>
                <input type="text" id="allowed_origins" name="allowed_origins" value="{{ old('allowed_origins', $client->allowed_origins) }}" placeholder="Any website">
                <div class="hint">Comma separated. Leave empty for mobile apps and servers.</div>
            </div>
        </div>
    </div>

    @php $access = old('access', $client->all_games ? 'all' : 'selected'); @endphp

    <div class="panel">
        <h2>Game access <small>These are also the only games in this app’s arcade</small></h2>

        <div class="radio-cards">
            <label>
                <input type="radio" name="access" value="all" @checked($access === 'all') onchange="toggleGames()">
                <div><b>All games</b><span>Includes games you publish later.</span></div>
            </label>
            <label>
                <input type="radio" name="access" value="selected" @checked($access === 'selected') onchange="toggleGames()">
                <div><b>Only selected games</b><span>New games stay hidden from this key until you tick them.</span></div>
            </label>
        </div>

        <fieldset id="game-picker" style="border: 0; padding: 0; margin: 0;">
            <legend class="muted" style="margin-bottom: 10px;">Games this key can use</legend>
            @if ($games->isEmpty())
                <div class="empty-state"><strong>No games yet</strong>Upload games first, then come back to choose.</div>
            @else
                <div class="pick">
                    @foreach ($games as $g)
                        <label>
                            <input type="checkbox" name="game_ids[]" value="{{ $g->id }}" @checked(in_array($g->id, old('game_ids', $allowed)))>
                            @include('admin._thumb', ['game' => $g])
                            <span>{{ $g->name }} @unless ($g->is_active)<span class="badge off">Hidden</span>@endunless</span>
                        </label>
                    @endforeach
                </div>
            @endif
        </fieldset>
    </div>

    @php $apiFields = old('api_fields', $client->apiFields()); @endphp
    <div class="panel">
        <h2>Game API fields <small>What <code>GET /api/games</code> sends to this app for each game</small></h2>
        <div class="field-pick">
            <label class="check is-locked"><input type="checkbox" checked disabled> slug</label>
            <label class="check is-locked"><input type="checkbox" checked disabled> name</label>
            @foreach (\App\Models\ApiClient::API_FIELDS as $field => $label)
                <label class="check"><input type="checkbox" name="api_fields[]" value="{{ $field }}" @checked(in_array($field, $apiFields, true))> {{ $label }}</label>
            @endforeach
        </div>
        <p class="hint">slug and name are always sent. Turning off a link also turns off its endpoint for this key: no <b>content_url</b> → <code>/content</code> answers 403, the same for <code>/download</code> and <code>/launch</code>.
            The banner is the one you upload on each game’s edit page.</p>
    </div>

    <div class="panel">
        <h2>Players and coins <small>Leave the URLs empty if this app doesn’t take part</small></h2>

        <div class="row">
            <div>
                <label for="identifier_label">How players are identified</label>
                <input type="text" id="identifier_label" name="identifier_label" value="{{ old('identifier_label', $client->identifier_label) }}" placeholder="Mobile number" required>
                <div class="hint">Shown on the sign-in form, e.g. “Jazz number”.</div>
            </div>
            <div>
                <label for="identifier_type">Identifier is</label>
                <select id="identifier_type" name="identifier_type">
                    <option value="msisdn" @selected(old('identifier_type', $client->identifier_type) !== 'text')>A Pakistani mobile number (saved as 923xxxxxxxxx)</option>
                    <option value="text" @selected(old('identifier_type', $client->identifier_type) === 'text')>Something else (user id, email…), saved as typed</option>
                </select>
                <div class="hint">Mobile numbers are saved in one format, so 0300…, +92 300… and 92300… are the same player.</div>
            </div>
        </div>

        <div class="row">
            <div>
                <label for="identifier_pattern">Format check <span class="muted">(optional)</span></label>
                <input type="text" id="identifier_pattern" name="identifier_pattern" value="{{ old('identifier_pattern', $client->identifier_pattern) }}" placeholder="^923\d{9}$">
                <div class="hint">A regular expression, checked after the number is put in 923… format.</div>
            </div>
        </div>

        <div class="row">
            <div>
                <label for="app_url">App link <span class="muted">(optional)</span></label>
                <input type="url" id="app_url" name="app_url" value="{{ old('app_url', $client->app_url) }}" placeholder="https://jazzesl.com.pk">
                <div class="hint">Where the “Back to app” button goes.</div>
            </div>
            <div>
                <label for="app_secret">Signing secret</label>
                <input type="password" id="app_secret" name="app_secret" autocomplete="new-password" placeholder="{{ $client->app_secret ? 'Saved — leave empty to keep' : 'At least 16 characters' }}">
                <div class="hint">Both sides sign requests with this. Share it with the app team privately.</div>
            </div>
        </div>

        <div class="row">
            <div>
                <label for="otp_send_url">Send OTP URL</label>
                <input type="url" id="otp_send_url" name="otp_send_url" value="{{ old('otp_send_url', $client->otp_send_url) }}" placeholder="https://app.example.com/api/tnz/send-otp">
            </div>
            <div>
                <label for="otp_verify_url">Check OTP URL</label>
                <input type="url" id="otp_verify_url" name="otp_verify_url" value="{{ old('otp_verify_url', $client->otp_verify_url) }}" placeholder="https://app.example.com/api/tnz/verify-otp">
            </div>
        </div>
        <div class="row">
            <div>
                <label for="credit_url">Add coins URL</label>
                <input type="url" id="credit_url" name="credit_url" value="{{ old('credit_url', $client->credit_url) }}" placeholder="https://app.example.com/api/tnz/credit">
            </div>
            <div></div>
        </div>
        <div class="hint" style="margin-top: -4px;">What each URL receives and must answer is in the API docs, “App integration”.</div>

        <label class="check"><input type="checkbox" name="handoff_enabled" value="1" @checked(old('handoff_enabled', $client->handoff_enabled))> The app can send signed-in players to TNZ Play (handoff API)</label>
        <label class="check"><input type="checkbox" name="login_enabled" value="1" @checked(old('login_enabled', $client->login_enabled))> Show “Sign in with {{ $client->name }}” on the TNZ Play sign-in page</label>
        <label class="check"><input type="checkbox" name="convert_enabled" value="1" @checked(old('convert_enabled', $client->convert_enabled))> Players can convert credits to this app’s coins</label>
        <label class="check"><input type="checkbox" name="otp_on_convert" value="1" @checked(old('otp_on_convert', $client->otp_on_convert))> Ask for an OTP on every conversion <span class="muted" style="font-weight: 400;">— off: only the first time, when linking</span></label>
        <label class="check"><input type="checkbox" name="session_only" value="1" @checked(old('session_only', $client->session_only))> Sign players out when they close the browser or app <span class="muted" style="font-weight: 400;">— off: they stay signed in on that device</span></label>

        <div class="row row-4" style="margin-top: 14px;">
            <div>
                <label for="coin_name">Coin name</label>
                <input type="text" id="coin_name" name="coin_name" value="{{ old('coin_name', $client->coin_name) }}" placeholder="coins" required>
            </div>
            <div>
                <label for="rate_credits">Rate</label>
                <div style="display: flex; align-items: center; gap: 6px;">
                    <input type="number" id="rate_credits" name="rate_credits" min="1" value="{{ old('rate_credits', $client->rate_credits) }}" required style="margin: 0;">
                    <span class="muted" style="white-space: nowrap;">credits =</span>
                </div>
            </div>
            <div>
                <label for="rate_coins">&nbsp;</label>
                <div style="display: flex; align-items: center; gap: 6px;">
                    <input type="number" id="rate_coins" name="rate_coins" min="1" value="{{ old('rate_coins', $client->rate_coins) }}" required style="margin: 0;">
                    <span class="muted" id="coin-label" style="white-space: nowrap;">{{ $client->coin_name }}</span>
                </div>
            </div>
            <div>
                <label for="min_credits">Smallest conversion</label>
                <input type="number" id="min_credits" name="min_credits" min="1" value="{{ old('min_credits', $client->min_credits) }}" required>
            </div>
        </div>
        <div class="row">
            <div>
                <label for="max_credits_day">Most credits a player can convert a day <span class="muted">(optional)</span></label>
                <input type="number" id="max_credits_day" name="max_credits_day" min="1" value="{{ old('max_credits_day', $client->max_credits_day) }}" placeholder="No limit">
            </div>
        </div>
    </div>

    @php $guestMode = old('guest_mode', $client->guest_mode ?: 'free'); @endphp
    <div class="panel">
        <h2>Sign up and guests <small>For players who open this app’s arcade without signing in</small></h2>
        <label for="signup_url">Sign-up page on your app <span class="muted">(optional)</span></label>
        <input type="url" id="signup_url" name="signup_url" value="{{ old('signup_url', $client->signup_url) }}" placeholder="https://jazzesl.com.pk/signup?from=arcade">
        <p class="hint">When this is set, “Sign in” in this arcade opens your page instead of ours. Sign the player up there, then call
            <code>POST /api/handoff</code> and send them to the <code>url</code> it returns. We add <code>next=/game/…</code> to your link; pass it back in the handoff as <code>next</code> so they land where they were.
            Converting credits still asks for an OTP. Empty: players sign in here with their number and an OTP.</p>

        <fieldset class="choice-list" style="margin-top: 16px;">
            <legend>Guests</legend>
            <label class="check"><input type="radio" name="guest_mode" value="free" @checked($guestMode === 'free')> Play freely <span class="muted" style="font-weight: 400;">— sign up only to keep credits</span></label>
            <label class="check"><input type="radio" name="guest_mode" value="timed" @checked($guestMode === 'timed')> Play for a while, then sign up
                <input type="number" name="guest_minutes" min="1" max="600" value="{{ old('guest_minutes', $client->guest_minutes ?: 5) }}" aria-label="Free minutes a day" style="width: 80px; display: inline-block; margin: 0 6px;"> minutes a day</label>
            <label class="check"><input type="radio" name="guest_mode" value="gate" @checked($guestMode === 'gate')> Sign up first <span class="muted" style="font-weight: 400;">— any click on a game opens sign-up (good for campaigns)</span></label>
        </fieldset>
        <p class="hint">Guests always see the credits they’re earning at the top, so they know they can keep and convert them.</p>
    </div>

    <div class="panel">
        <h2>EngageTrax <small>Send this arcade’s players and events to the app’s EngageTrax</small></h2>
        <div class="row">
            <div>
                <label for="etx_web_key">Website key</label>
                <input type="text" id="etx_web_key" name="etx_web_key" value="{{ old('etx_web_key', $client->etx_web_key) }}" autocomplete="off" spellcheck="false">
            </div>
            <div>
                <label for="etx_server_key">Server key</label>
                <input type="password" id="etx_server_key" name="etx_server_key" autocomplete="new-password" placeholder="{{ $client->etx_server_key ? 'Saved — leave empty to keep' : 'Secret, from the app manager' }}">
            </div>
        </div>
        <p class="hint">Use the keys of this app in EngageTrax (for ESL Arcade: the ESL app), so players join their existing profile there.
            Players are sent with their {{ strtolower($client->identifier_label ?: 'number') }} as the identifier, the same one the app sends.
            Empty: this arcade uses TNZ Play’s keys from <code>.env</code>. Add this arcade’s address to the website key’s allowed sites in EngageTrax.</p>
    </div>

    <div class="panel">
        <h2>Arcade <small>What this app’s players see: they get this look, only this key’s games, and their own wallet</small></h2>

        <div class="row">
            <div>
                <label for="arcade_name">Arcade name</label>
                <input type="text" id="arcade_name" name="arcade_name" maxlength="60" value="{{ old('arcade_name', $client->arcade_name) }}" placeholder="{{ $client->name }} Arcade">
                <div class="hint">Shown in the browser tab and when there’s no logo. Empty = “{{ $client->name }}”.</div>
            </div>
            <div>
                <label for="arcade_host">Own address <span class="muted">(optional)</span></label>
                <input type="text" id="arcade_host" name="arcade_host" maxlength="150" value="{{ old('arcade_host', $client->arcade_host) }}" placeholder="games.jazzesl.com.pk">
                <div class="hint">Point this domain at this server. Anyone opening it sees this arcade. Without it, players see it after coming from the app.</div>
            </div>
        </div>

        <div class="row">
            <div>
                <label for="arcade_logo">Logo</label>
                @if ($client->arcade_logo)
                    <div class="logo-current" style="background: {{ $client->theme_bg ?: '#f3f4f6' }};"><img src="{{ $client->arcadeLogoUrl() }}" alt=""></div>
                @endif
                <input type="file" id="arcade_logo" name="arcade_logo" accept="image/png,image/jpeg,image/webp,image/svg+xml,image/gif">
                <div class="hint">Wide logo, PNG/SVG with a transparent background. Shown 34px tall.</div>
                @if ($client->arcade_logo)
                    <label class="check" style="margin-top: 6px;"><input type="checkbox" name="remove_logo" value="1"> Remove logo</label>
                @endif
            </div>
            <div>
                <label for="skin-preset">Start from</label>
                <select id="skin-preset">
                    <option value="">Pick a style to fill the colours…</option>
                    <option value="dark-yellow">Dark navy + yellow (ESL style)</option>
                    <option value="light-lime">Light + lime green + pink (ZVL style)</option>
                    <option value="dark-red">Dark + red</option>
                    <option value="light-blue">Light + blue</option>
                    <option value="tnz">TNZ Play default</option>
                </select>
                <div class="hint">Then fine-tune below.</div>
            </div>
        </div>

        <div class="row row-4" style="margin-top: 14px;">
            <div>
                <label for="theme_mode">Mode</label>
                <select id="theme_mode" name="theme_mode">
                    <option value="light" @selected(old('theme_mode', $client->theme_mode) === 'light')>Light</option>
                    <option value="dark" @selected(old('theme_mode', $client->theme_mode) === 'dark')>Dark</option>
                </select>
            </div>
            <div>
                <label for="theme_font">Heading font</label>
                <select id="theme_font" name="theme_font">
                    @foreach (\App\Models\ApiClient::FONTS as $font => $label)
                        <option value="{{ $font }}" @selected(old('theme_font', $client->theme_font) === $font)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div style="grid-column: span 2;">
                <label class="check" style="margin-top: 34px;"><input type="checkbox" id="theme_caps" name="theme_caps" value="1" @checked(old('theme_caps', $client->theme_caps))> Headings in capitals</label>
            </div>
        </div>

        <div class="swatches">
            @foreach ([
                'theme_header' => ['Header', '#f3f4f6'],
                'theme_header_text' => ['Header text', '#1f2328'],
                'theme_bg' => ['Page background', '#f3f4f6'],
                'theme_card' => ['Cards', '#fafbfc'],
                'theme_accent' => ['Buttons', '#0b7f5c'],
                'theme_on_accent' => ['Button text', '#ffffff'],
                'theme_highlight' => ['Highlight', '#0b7f5c'],
            ] as $field => [$label, $default])
                <div class="swatch">
                    <label for="{{ $field }}">{{ $label }}</label>
                    <div class="swatch-row">
                        <input type="color" data-for="{{ $field }}" value="{{ old($field, $client->$field) ?: $default }}" aria-label="{{ $label }} colour picker">
                        <input type="text" id="{{ $field }}" name="{{ $field }}" maxlength="7" value="{{ old($field, $client->$field) }}" placeholder="{{ $default }}">
                    </div>
                </div>
            @endforeach
        </div>
        <div class="hint">Empty = TNZ Play’s colour. Header text empty = white or dark, whichever reads better. Highlight colours the wallet chip.</div>

        <div class="skin-preview" id="skin-preview" aria-hidden="true">
            <div class="sp-header">
                @if ($client->arcade_logo)
                    <img src="{{ $client->arcadeLogoUrl() }}" alt="" class="sp-logo">
                @else
                    <span class="sp-name">{{ $client->arcadeTitle() }}</span>
                @endif
                <span class="sp-search">Search for games</span>
                <span class="sp-signin">Sign in</span>
            </div>
            <div class="sp-card">
                <span class="sp-title">Popular right now</span>
                <span class="sp-text">Mandi Merge · Puzzle</span>
                <span class="sp-row"><span class="sp-btn">Play now</span><span class="sp-chip">● 120</span></span>
            </div>
        </div>
    </div>

    <p style="display: flex; gap: 10px;">
        <button class="btn btn-primary" type="submit">Save</button>
        <a class="btn btn-soft" href="{{ route('clients.index') }}">Cancel</a>
    </p>
</form>
<script>
// arcade skin: presets, colour pickers <-> text fields, live preview
(function () {
    var presets = {
        'dark-yellow': { theme_mode: 'dark', theme_header: '#121c30', theme_header_text: '#ffffff', theme_bg: '#0f1a2e', theme_card: '#1a2740', theme_accent: '#ffd400', theme_on_accent: '#111111', theme_highlight: '#e0242f', theme_font: 'Teko', caps: true },
        'light-lime': { theme_mode: 'light', theme_header: '#8cc63f', theme_header_text: '#ffffff', theme_bg: '#eef5e3', theme_card: '#ffffff', theme_accent: '#8cc63f', theme_on_accent: '#ffffff', theme_highlight: '#e6007e', theme_font: 'Kanit', caps: false },
        'dark-red': { theme_mode: 'dark', theme_header: '#0c0c0c', theme_header_text: '#ffffff', theme_bg: '#141414', theme_card: '#1f1f1f', theme_accent: '#e53935', theme_on_accent: '#ffffff', theme_highlight: '#ffb300', theme_font: 'Oswald', caps: true },
        'light-blue': { theme_mode: 'light', theme_header: '#1a73e8', theme_header_text: '#ffffff', theme_bg: '#f1f5fb', theme_card: '#ffffff', theme_accent: '#1a73e8', theme_on_accent: '#ffffff', theme_highlight: '#1a73e8', theme_font: 'Poppins', caps: false },
        'tnz': { theme_mode: 'light', theme_header: '', theme_header_text: '', theme_bg: '', theme_card: '', theme_accent: '', theme_on_accent: '', theme_highlight: '', theme_font: '', caps: false }
    };
    var fields = ['theme_header', 'theme_header_text', 'theme_bg', 'theme_card', 'theme_accent', 'theme_on_accent', 'theme_highlight'];
    var defaults = { theme_header: '#f3f4f6', theme_header_text: '#1f2328', theme_bg: '#f3f4f6', theme_card: '#fafbfc', theme_accent: '#0b7f5c', theme_on_accent: '#ffffff', theme_highlight: '#0b7f5c' };
    var preview = document.getElementById('skin-preview');

    function val(f) { var v = document.getElementById(f).value.trim(); return /^#[0-9a-f]{6}$/i.test(v) ? v : ''; }
    function paint() {
        var dark = document.getElementById('theme_mode').value === 'dark';
        var bg = val('theme_bg') || (dark ? '#202124' : defaults.theme_bg);
        var card = val('theme_card') || (dark ? '#292a2d' : defaults.theme_card);
        var accent = val('theme_accent') || (dark ? '#5bb974' : defaults.theme_accent);
        preview.style.background = bg;
        var header = val('theme_header') || bg;
        var headerText = val('theme_header_text');
        if (!headerText) {
            var n = parseInt(header.slice(1), 16), lum = (0.2126 * (n >> 16) + 0.7152 * ((n >> 8) & 255) + 0.0722 * (n & 255)) / 255;
            headerText = lum > 0.6 ? '#1f2328' : '#ffffff';
        }
        var head = preview.querySelector('.sp-header');
        head.style.background = header;
        head.style.color = headerText;
        var signin = preview.querySelector('.sp-signin');
        var same = val('theme_header') && val('theme_header').toLowerCase() === accent.toLowerCase();
        signin.style.background = same ? headerText : accent;
        signin.style.color = same ? header : (val('theme_on_accent') || '#ffffff');
        preview.querySelector('.sp-card').style.background = card;
        preview.querySelector('.sp-card').style.color = dark ? '#e8eaed' : '#2b2f36';
        preview.querySelector('.sp-btn').style.background = accent;
        preview.querySelector('.sp-btn').style.color = val('theme_on_accent') || '#ffffff';
        preview.querySelector('.sp-chip').style.borderColor = val('theme_highlight') || accent;
        preview.querySelector('.sp-chip').style.color = val('theme_highlight') || accent;
        var title = preview.querySelector('.sp-title');
        var font = document.getElementById('theme_font').value;
        title.style.fontFamily = font ? '"' + font + '", sans-serif' : '';
        title.style.textTransform = document.getElementById('theme_caps').checked ? 'uppercase' : 'none';
    }

    fields.forEach(function (f) {
        var text = document.getElementById(f);
        var picker = document.querySelector('[data-for="' + f + '"]');
        picker.addEventListener('input', function () { text.value = picker.value; paint(); });
        text.addEventListener('input', function () { if (val(f)) picker.value = val(f); paint(); });
    });
    ['theme_mode', 'theme_font', 'theme_caps'].forEach(function (id) { document.getElementById(id).addEventListener('change', paint); });

    document.getElementById('skin-preset').addEventListener('change', function () {
        var p = presets[this.value];
        if (!p) return;
        fields.forEach(function (f) {
            document.getElementById(f).value = p[f];
            document.querySelector('[data-for="' + f + '"]').value = p[f] || defaults[f];
        });
        document.getElementById('theme_mode').value = p.theme_mode;
        document.getElementById('theme_font').value = p.theme_font;
        document.getElementById('theme_caps').checked = p.caps;
        paint();
    });

    // load the heading fonts for the preview only
    var link = document.createElement('link');
    link.rel = 'stylesheet';
    link.href = 'https://fonts.googleapis.com/css2?family=Oswald:wght@600&family=Barlow+Condensed:wght@600&family=Teko:wght@600&family=Rajdhani:wght@600&family=Kanit:wght@600&family=Poppins:wght@600&display=swap';
    document.head.appendChild(link);
    paint();
})();

document.getElementById('coin_name').addEventListener('input', function () {
    document.getElementById('coin-label').textContent = this.value || 'coins';
});
</script>
@endsection

@push('scripts')
<script>
    function toggleGames() {
        var all = document.querySelector('input[name="access"][value="all"]').checked;
        var picker = document.getElementById('game-picker');
        // only dimmed (not disabled) so ticked games are kept for later
        picker.style.opacity = all ? .45 : 1;
        picker.style.pointerEvents = all ? 'none' : '';
        picker.setAttribute('aria-hidden', all ? 'true' : 'false');
    }
    toggleGames();
</script>
@endpush
