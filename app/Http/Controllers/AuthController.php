<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class AuthController extends Controller
{
    private const TURNSTILE_ACTION = 'login';

    private const TURNSTILE_VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    private const MAX_LOGIN_ATTEMPTS = 5;

    private const LOCKOUT_DECAY_SECONDS = 60;

    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = $this->throttleKey($credentials['email'], (string) $request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_LOGIN_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors([
                'email' => "Terlalu banyak percobaan masuk. Silakan coba lagi dalam {$seconds} detik.",
            ])->onlyInput('email');
        }

        if (! $this->verifyTurnstile($request)) {
            return back()->withErrors([
                'turnstile' => 'Verifikasi keamanan Turnstile gagal. Silakan coba lagi.',
            ])->onlyInput('email');
        }

        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'))
                ->with('success', 'Selamat datang kembali, '.Auth::user()->name.'!');
        }

        RateLimiter::hit($throttleKey, self::LOCKOUT_DECAY_SECONDS);

        return back()->withErrors([
            'email' => 'Email atau kata sandi yang Anda masukkan salah.',
        ])->onlyInput('email');
    }

    private function throttleKey(string $email, string $ip): string
    {
        return Str::transliterate(Str::lower($email).'|'.$ip);
    }

    private function verifyTurnstile(Request $request): bool
    {
        $token = $request->input('cf-turnstile-response');
        $secret = (string) config('services.turnstile.secret', '');
        $expectedHostnames = config('services.turnstile.hostnames', []);

        if (
            ! is_string($token)
            || $token === ''
            || strlen($token) > 2048
            || $secret === ''
            || ! is_array($expectedHostnames)
            || empty($expectedHostnames)
        ) {
            return false;
        }

        try {
            $response = Http::asForm()
                ->timeout(10)
                ->post(self::TURNSTILE_VERIFY_URL, [
                    'secret' => $secret,
                    'response' => $token,
                    'remoteip' => $request->ip(),
                ]);

            if (! $response->successful()) {
                return false;
            }

            $result = $response->json();
        } catch (Throwable) {
            return false;
        }

        return is_array($result)
            && ($result['success'] ?? false) === true
            && ($result['action'] ?? null) === self::TURNSTILE_ACTION
            && in_array($result['hostname'] ?? null, $expectedHostnames, true);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('success', 'Anda telah berhasil keluar dari sistem.');
    }
}
