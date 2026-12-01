<?php

declare(strict_types=1);

namespace App\Http\Controllers\Central\Admin;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController
{
    public function show()
    {
        return view('central.admin.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|exists:admins',
            'password' => 'required',
        ]);

        $this->ensureIsNotRateLimited($request);

        if (! auth()->guard('admin')->attempt($data)) {
            RateLimiter::hit($this->throttleKey($request));

            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        return redirect()->route('admin.tenants.index');
    }

    public function logout(Request $request)
    {
        auth()->guard('admin')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function returnFromImpersonation(Request $request)
    {
        if (! $request->hasValidSignature()) {
            abort(401, 'Invalid or expired return token');
        }

        $adminId = $request->query('admin_id');

        auth()->guard('admin')->loginUsingId($adminId);

        return redirect(route('admin.tenants.index'));
    }

    /**
     * Ensure the authentication request is not rate limited.
     */
    protected function ensureIsNotRateLimited(Request $request): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey($request), 5)) {
            return;
        }

        event(new Lockout($request));

        $seconds = RateLimiter::availableIn($this->throttleKey($request));

        throw ValidationException::withMessages([
            'email' => __('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the authentication rate limiting throttle key.
     */
    protected function throttleKey(Request $request): string
    {
        return Str::transliterate(Str::lower($request->input('email')).'|'.$request->ip());
    }
}
