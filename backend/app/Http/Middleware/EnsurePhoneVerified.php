<?php

namespace App\Http\Middleware;

use Closure;
use Auth;
use Illuminate\Contracts\Auth\MustVerifyEmail;

class EnsurePhoneVerified
{
    /**
     * Handle an incoming request.
     *
     * This store verifies customers through phone OTP verification.
     * The phone OTP flow stores the verification flag in email_verified_at.
     * Users who are not verified yet are sent to the phone OTP verification page
     * instead of Laravel's default email verification page.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse|null
     */
    public function handle($request, Closure $next)
    {
        if (Auth::check() &&
            Auth::user()->user_type == 'customer' &&
            Auth::user() instanceof MustVerifyEmail &&
            ! Auth::user()->hasVerifiedEmail()) {
            $user = Auth::user();
            $requiresPhoneVerify = ($user->email == null) && ((int) get_setting('registration_phone_verification') === 1);
            $requiresEmailVerify = ($user->email != null) && ((int) get_setting('email_verification') === 1);

            if ($requiresPhoneVerify) {
                session(['link' => url()->current()]);
                return redirect()->route('verification');
            }
            if ($requiresEmailVerify) {
                session(['link' => url()->current()]);
                return redirect()->route('verification.notice');
            }
        }

        return $next($request);
    }
}
