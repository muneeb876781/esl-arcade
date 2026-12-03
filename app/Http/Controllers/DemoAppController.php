<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/*
| A pretend app, for testing sign-in, linking and conversions before ESL / ZVL build theirs.
| Only on when DEMO_APP=true. In admin > API keys, point an app's URLs here:
|   send OTP:   {site}/api/demo-app/send-otp
|   verify OTP: {site}/api/demo-app/verify-otp
|   credit:     {site}/api/demo-app/credit
| and use the same secret as DEMO_APP_SECRET. The code is always 123456.
*/
class DemoAppController extends Controller
{
    public function sendOtp(Request $request)
    {
        if ($error = $this->checkSignature($request)) {
            return $error;
        }

        return response()->json([
            'success'    => true,
            'request_id' => 'demo-' . substr(md5($request->input('identifier') . microtime()), 0, 10),
            'message'    => 'Demo app: your code is 123456.',
        ]);
    }

    public function verifyOtp(Request $request)
    {
        if ($error = $this->checkSignature($request)) {
            return $error;
        }

        return $request->input('otp') === '123456'
            ? response()->json(['success' => true, 'name' => 'Demo player'])
            : response()->json(['success' => false, 'message' => 'Wrong code.']);
    }

    public function credit(Request $request)
    {
        if ($error = $this->checkSignature($request)) {
            return $error;
        }

        // the same conversion_id must never add coins twice
        $id = (string) $request->input('conversion_id');
        if (!Cache::add('demo-credit:' . $id, true, now()->addDays(30))) {
            return response()->json(['success' => true, 'duplicate' => true]);
        }
        Log::info('Demo app credited coins', $request->only('identifier', 'coins', 'conversion_id'));

        return response()->json(['success' => true]);
    }

    // the same check a real app should do on our calls
    private function checkSignature(Request $request)
    {
        $time = (string) $request->header('X-TNZ-Timestamp');
        $expected = hash_hmac('sha256', $time . '.' . $request->getContent(), (string) config('gamehub.demo_app_secret'));

        if (!$time || abs(time() - (int) $time) > 300 || !hash_equals($expected, (string) $request->header('X-TNZ-Signature'))) {
            return response()->json(['success' => false, 'message' => 'Bad signature.'], 401);
        }

        return null;
    }
}
