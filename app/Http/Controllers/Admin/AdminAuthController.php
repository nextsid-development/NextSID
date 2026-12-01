<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\CaptchaChallenge;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminAuthController extends Controller
{
    public function create(Request $request, CaptchaChallenge $captcha): View
    {
        return view('admin.auth.login', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'captcha' => $captcha->issue($request, 'admin-login'),
        ]);
    }

    public function store(Request $request, CaptchaChallenge $captcha): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string'],
            'captcha_token' => ['required', 'string', 'size:48'],
            'captcha_answer' => ['required', 'digits_between:1,2'],
        ]);
        $captcha->assertValid($request, 'admin-login');
        $adminPath = $request->attributes->get('admin_path');
        $village = $request->attributes->get('village');
        $throttleKey = hash(
            'sha256',
            $village['slug'].'|'.mb_strtolower($credentials['email']).'|'.$request->ip()
        );

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Terlalu banyak percobaan masuk. Silakan coba kembali dalam satu menit.',
            ]);
        }

        $authenticated = Auth::attempt([
            'email' => mb_strtolower($credentials['email']),
            'password' => $credentials['password'],
        ]);
        $user = Auth::user();

        if (! $authenticated || ! $user instanceof User || ! $user->canAccessAdmin()) {
            Auth::logout();
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi tidak sesuai.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        return redirect()->intended($adminPath);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->to($request->attributes->get('admin_path').'/login');
    }
}
