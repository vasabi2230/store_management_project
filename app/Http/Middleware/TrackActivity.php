<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TrackActivity
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user) {
            $loginId = $request->session()->get('login_log_id');

            // an account that the admin switched off is logged out at once
            if (!$user->is_active) {
                if ($loginId) {
                    DB::table('tbl_user_logins')->where('id', $loginId)
                        ->update(['logout_at' => now(), 'last_seen_at' => now()]);
                }

                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')
                    ->withErrors(['email' => 'Your account is switched off. Ask the admin.']);
            }

            // remember "he was here" (at most once a minute, so the database is not hit on every click)
            if ($loginId && time() - (int) $request->session()->get('last_touch', 0) >= 60) {
                DB::table('tbl_user_logins')->where('id', $loginId)->update(['last_seen_at' => now()]);
                $request->session()->put('last_touch', time());
            }
        }

        return $next($request);
    }
}