# App integration: players, OTP and coins

How an app (Jazz ESL, Z VictoryLeague, or any other) connects its players to TNZ Play.

- Players **play on TNZ Play** and earn **TNZ credits** (play time, finished matches, daily goals...).
- A player can **convert credits into your app's coins** at the rate set in Admin → API keys → Edit.
- Your app identifies its players by one **identifier** (for ESL: the MSISDN, e.g. `923001234567`).

## Your own arcade and wallet

Players from your app get **your app's arcade**: your name, logo and colours, only the games ticked on your API key, and a **wallet of their own** for your app. Credits in that wallet only convert to your coins. Players who sign up on TNZ Play directly have a separate TNZ wallet.

Players see your arcade when they:

- arrive with a handoff link (below), or sign in with your app's OTP; the browser remembers it, even after they sign out
- open your arcade's own address, if you set one (e.g. `games.jazzesl.com.pk`, pointed at the TNZ Play server)

Set the look in **Admin → API keys → Edit → Arcade**. The same reward rules apply in every arcade, but each wallet has its own daily cap, streak and goals.

There are four pieces. You can build only the ones you need.

| # | Who calls | What | Needed for |
|---|---|---|---|
| 1 | Your backend → TNZ Play | `POST /api/handoff` | Sending a signed-in player from your app to TNZ Play |
| 2 | TNZ Play → your backend | `send-otp` | “Sign in with your app”, linking, converting |
| 3 | TNZ Play → your backend | `verify-otp` | Same as 2 |
| 4 | TNZ Play → your backend | `credit` | Converting credits into your coins |

Set your URLs, the signing secret, coin name and rate in **Admin → API keys → Edit → Players and coins**.

---

## 1. Handoff: send a signed-in player to TNZ Play

Your backend asks for a one-time link, then opens it in the browser or WebView.

```
POST https://{tnz-play}/api/handoff
X-API-KEY: your-api-key
Content-Type: application/json

{
  "identifier": "923001234567",
  "name": "Ali",                                  // optional
  "return_url": "https://jazzesl.com.pk/games",   // optional, for the "Back to app" button
  "game": "mandi-merge",                          // optional, open this game directly
  "next": "/game/mandi-merge"                     // optional, the path we sent to your sign-up page
}
```

```json
{ "success": true, "url": "https://{tnz-play}/auth/handoff/8Hq...", "expires_in": 300, "new_player": false, "credits": 120 }
```

- `url` uses your arcade's own address when one is set. `credits` is the player's balance in **your app's wallet**.
- `game` must be one of the games on your API key.

- The link works **once** and for **5 minutes**. Ask for a new one each time.
- The first time an identifier comes in, TNZ Play creates the player's wallet.
- Call this from your **server**, never from the app, so the API key stays secret.
- “Handoff” must be ticked for your key.

- `next` wins over `game`. It must be a path on the arcade (starts with one `/`).

Errors: `403` handoff off or player blocked · `422` bad identifier, return_url or next · `404` unknown game.

### Your own sign-up page (optional)

Set **Sign-up page on your app** on your API key (Admin → API keys → Sign up and guests).
Then “Sign in” in your arcade opens your page instead of TNZ Play’s number + OTP page:

1. A guest taps Sign in (or their free play runs out). We open
   `https://your-app/signup?from=arcade&next=%2Fgame%2Fmandi-merge`.
2. You sign them up or sign them in, in your own way.
3. Your **server** calls `POST /api/handoff` with their number and the `next` you got.
4. You send the browser to the `url` in the reply. They're signed in to your arcade and back on the game.

`new_player` in the reply tells you if this was their first time in the arcade. Converting credits works the same as before: the OTP still confirms each conversion.

### Guests in your arcade

Pick one on your API key:

| Setting | What guests get |
|---|---|
| Play freely | Play everything. Sign up only to keep credits. |
| Play for a while, then sign up | N minutes of play a day, then a “Sign up to keep playing” pop-up. |
| Sign up first | Tapping any game opens sign-up. Good for campaigns. |

Guests always see the credits they've earned today in the header ("Sign in to keep"). Those credits are added to their wallet when they sign in.

---

## How TNZ Play calls your app (2, 3, 4)

Every call is `POST` with a JSON body and two headers:

```
X-TNZ-Timestamp: 1764748800
X-TNZ-Signature: hex( HMAC_SHA256( "{timestamp}.{raw body}", signing_secret ) )
```

On your side:

1. Rebuild the signature from the **raw** request body and compare with `hash_equals`.
2. Refuse when the timestamp is more than 5 minutes off.
3. Always answer JSON with a `success` key (`true` / `false`). Add `message` on failure — players see it.

```php
// Laravel example
$time = (string) $request->header('X-TNZ-Timestamp');
$expected = hash_hmac('sha256', $time . '.' . $request->getContent(), config('services.tnz.secret'));

if (abs(time() - (int) $time) > 300 || !hash_equals($expected, (string) $request->header('X-TNZ-Signature'))) {
    return response()->json(['success' => false, 'message' => 'Bad signature.'], 401);
}
```

TNZ Play waits up to 10 seconds per call.

---

## 2. send-otp

Send a one-time code to the player (SMS, in-app, however you already do it).

```json
{ "identifier": "923001234567", "purpose": "login" }
```

`purpose` is `login`, `link` or `convert` — use it for the SMS text if you like.

Answer:

```json
{ "success": true, "request_id": "abc123", "message": "Code sent to 0300***4567" }
```

`request_id` is optional; if you send one, it comes back in `verify-otp`.
Answer `success: false` with a message for unknown numbers, blocked users, too many codes, and so on.

TNZ Play also limits this to 5 codes per number per 10 minutes.

## 3. verify-otp

```json
{ "identifier": "923001234567", "request_id": "abc123", "otp": "482913", "purpose": "login" }
```

Answer:

```json
{ "success": true, "name": "Ali" }
```

`name` is optional; it fills the player's name the first time. A code must work only once.
Players get 5 tries per code on TNZ Play; codes expire after 5 minutes there.

## 4. credit

Add coins to the player's account.

```json
{ "identifier": "923001234567", "coins": 15, "credits": 150, "conversion_id": "tnz-381" }
```

Answer:

```json
{ "success": true }
```

**Important: `conversion_id` must never add coins twice.** Store it with a unique index. If the same id comes again, add nothing and answer `success: true`.

TNZ Play takes the credits from the wallet first, then calls you up to 3 times. If all 3 fail, the conversion is marked **failed** and the credits go back to the player. Each conversion is listed in Admin → Conversions with your answer.

---

## Conversion rate

Set as “**X credits = Y coins**” per app. The coins are rounded down, and only the credits needed are used:

```
rate 100 credits = 10 coins, player converts 155
coins = floor(155 × 10 / 100) = 15
credits used = ceil(15 × 100 / 10) = 150
```

You can also set the smallest conversion and a daily limit per player.
With “Ask for an OTP on every conversion” off, only the first conversion (which links the account) needs a code.

---

## Testing without your app: the demo app

Put these in `.env` on a test server:

```
DEMO_APP=true
DEMO_APP_SECRET=any-long-test-secret
```

Then in Admin → API keys → Edit, set:

| Field | Value |
|---|---|
| Send OTP URL | `https://{tnz-play}/api/demo-app/send-otp` |
| Check OTP URL | `https://{tnz-play}/api/demo-app/verify-otp` |
| Add coins URL | `https://{tnz-play}/api/demo-app/credit` |
| Signing secret | the same as `DEMO_APP_SECRET` |

The code is always **123456**. Credits are written to the Laravel log. Keep `DEMO_APP=false` in production.
