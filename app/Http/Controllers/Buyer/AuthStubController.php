<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Controller autentikasi sementara (stub) untuk pengujian fitur Buyer (PBI #25 & #27)
 * hingga modul autentikasi utama dari tim di-merge.
 */
class AuthStubController extends Controller
{
    public function showLogin(Request $request)
    {
        if (Auth::check()) {
            return redirect()->route('home');
        }

        $backUrl = $this->resolveSafeBackUrl($request);

        return view('buyer.auth-login-stub', [
            'backUrl' => $backUrl,
        ]);
    }

    /**
     * Tentukan URL kembali yang aman agar pengguna yang batal login tidak terjebak loop redirect.
     */
    private function resolveSafeBackUrl(Request $request): string
    {
        $fallback = route('home');
        $previous = (string) url()->previous();

        if ($previous === '' || $previous === $request->fullUrl()) {
            return $fallback;
        }

        $prevParts = parse_url($previous);
        $currHost = $request->getHost();

        if (! is_array($prevParts) || (($prevParts['host'] ?? '') !== '' && $prevParts['host'] !== $currHost)) {
            return $fallback;
        }

        $path = '/' . ltrim((string) ($prevParts['path'] ?? '/'), '/');
        $blockedPrefixes = ['/login', '/logout', '/orders', '/pesanan', '/wishlist'];
        foreach ($blockedPrefixes as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                return $fallback;
            }
        }

        return $previous;
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            return redirect()->route('home');
        }

        return back()
            ->withErrors(['email' => 'Email atau kata sandi tidak sesuai.'])
            ->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
