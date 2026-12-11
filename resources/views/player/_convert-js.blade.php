<script>
// conversion: live "you send / you get", Min/Half/All, the "sending" pop-up and the result pop-up
(function () {
    var fmt = function (n) { return Number(n).toLocaleString(); };
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var sending = document.getElementById('cv-sending');

    document.querySelectorAll('.convert-card.cv').forEach(function (form) {
        var input = form.querySelector('input[name="credits"]');
        if (!input) return;   // not enough credits yet
        var range = form.querySelector('.cv-range');
        var rc = +form.dataset.rateCredits, ro = +form.dataset.rateCoins, min = +form.dataset.min, bal = +form.dataset.balance;
        var step = +form.dataset.step || 1;   // smallest amount that gives whole coins (100:100 -> 1)
        var sendEl = form.querySelector('[data-send]'), getEl = form.querySelector('[data-get]');
        var button = form.querySelector('.cv-submit');

        function quote(credits) {
            var coins = Math.floor(credits * ro / rc);
            return { coins: coins, used: Math.ceil(coins * rc / ro) };
        }
        function update(from) {
            var credits = Math.max(0, Math.min(bal, parseInt(input.value, 10) || 0));
            if (from === 'range') { credits = +range.value; input.value = credits; } else if (range) { range.value = credits; }
            var q = quote(credits);
            var ok = credits >= min && q.coins > 0;
            sendEl.textContent = fmt(ok ? q.used : credits);
            getEl.textContent = fmt(ok ? q.coins : 0);
            form.classList.toggle('is-invalid', !ok);
            button.disabled = !ok;
            button.textContent = ok
                ? 'Convert ' + fmt(q.used) + ' credits → ' + fmt(q.coins) + ' ' + form.dataset.coin
                : (credits < min ? 'Minimum is ' + fmt(min) + ' credits' : 'Too few credits for one ' + form.dataset.coin);
        }
        input.addEventListener('input', function () { update('input'); });
        if (range) range.addEventListener('input', function () { update('range'); });
        form.querySelectorAll('[data-pick]').forEach(function (b) {
            b.addEventListener('click', function () {
                var pick = b.dataset.pick;
                var v = pick === 'min' ? min : pick === 'half' ? Math.max(min, Math.floor(bal / 2 / step) * step) : Math.floor(bal / step) * step;
                input.value = Math.min(v, bal);
                update('input');
            });
        });
        update('input');

        form.addEventListener('submit', function () {
            var q = quote(parseInt(input.value, 10) || 0);
            openSending(q.used, q.coins, form.dataset.coin, form.dataset.app, form.dataset.otp === '1');
            if (window.ghTrack) ghTrack('convert_started', { credits: q.used, coins: q.coins, app: form.dataset.app });
            button.disabled = true;
        });
    });

    // OTP page for a conversion: same pop-up after "Confirm and send"
    var otpForm = document.querySelector('form[data-convert-otp]');
    if (otpForm) {
        otpForm.addEventListener('submit', function () {
            openSending(+otpForm.dataset.credits, +otpForm.dataset.coins, otpForm.dataset.coin, otpForm.dataset.app, false);
        });
    }

    function openSending(credits, coins, coin, app, otp) {
        if (!sending) return;
        sending.querySelector('[data-m-send]').textContent = fmt(credits);
        sending.querySelector('[data-m-get]').textContent = fmt(coins) + ' ' + coin;
        var stepText = otp
            ? ['Asking ' + app + ' for a code', 'You enter the code', 'Coins added to ' + app]
            : ['Credits taken from your wallet', 'Sent to ' + app, 'Coins added'];
        sending.querySelectorAll('[data-m-step]').forEach(function (li, i) { li.textContent = stepText[i]; });
        if (otp) {
            sending.querySelector('[data-m-title]').textContent = 'Sending you a code…';
            sending.querySelector('[data-m-text]').textContent = app + ' will text you a code to confirm ' + fmt(credits) + ' credits → ' + fmt(coins) + ' ' + coin + '.';
        }
        sending.hidden = false;
        requestAnimationFrame(function () { sending.classList.add('is-open'); });
        // light up the steps one by one while the page works
        var steps = sending.querySelectorAll('.cv-steps li');
        if (!otp) {
            setTimeout(function () { steps[1].classList.add('on'); }, 700);
            setTimeout(function () { steps[2].classList.add('on'); }, 1700);
        }
    }

    // result pop-up: count the coins up, close with the button, Esc or a click outside
    var result = document.getElementById('cv-result');
    if (result) {
        var count = result.querySelector('.cv-count');
        if (count && !reduce) {
            var to = +count.dataset.to, start = performance.now();
            (function tick(t) {
                var p = Math.min(1, (t - start) / 900);
                count.textContent = fmt(Math.round(to * (1 - Math.pow(1 - p, 3))));
                if (p < 1) requestAnimationFrame(tick);
            })(start);
        }
        var close = function () { result.classList.remove('is-open'); setTimeout(function () { result.hidden = true; }, 200); };
        result.querySelectorAll('[data-close]').forEach(function (b) { b.addEventListener('click', close); });
        result.addEventListener('click', function (e) { if (e.target === result) close(); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
        var primary = result.querySelector('.cv-actions .btn-primary');
        if (primary) primary.focus();
    }
})();
</script>
