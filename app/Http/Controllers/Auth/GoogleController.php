<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleController extends Controller
{
    public function redirectToGoogle()
    {
        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback()
    {
        try {
            $socialiteDriver = Socialite::driver('google');
            if (app()->environment('local')) {
                $socialiteDriver->stateless();
            }

            $googleUser = $socialiteDriver->user();

            // 1. Cari user berdasarkan google_id atau email
            $user = User::where('google_id', $googleUser->getId())
                ->orWhere('email', $googleUser->getEmail())
                ->first();

            $isNewUser = false;

            if ($user && $user->status !== 'active') {
                return redirect()->route('login')->withErrors(['email' => 'Akun dinonaktifkan. Hubungi pemilik usaha.']);
            }

            // Google hanya mengirim email yang sudah diverifikasi pemiliknya.
            $googleVerified = $this->googleEmailIsVerified($googleUser);

            if ($user) {
                $updates = [];
                if (! $user->google_id) {
                    $updates['google_id'] = $googleUser->getId();
                }
                if ($googleVerified && ! $user->hasVerifiedEmail()) {
                    // Akun email belum terverifikasi lalu diklaim via Google: pemilik email sah
                    // adalah pengguna Google ini. Ganti kata sandi agar akun pra-daftar oleh
                    // pihak lain tidak bisa dipakai masuk (pre-account hijack).
                    $updates['email_verified_at'] = now();
                    $updates['password'] = Hash::make(Str::random(40));
                    $updates['remember_token'] = Str::random(60);
                }
                if ($updates) {
                    $user->forceFill($updates)->save();
                }
            } else {
                // 2. Registrasi User Baru: email dari Google sudah terverifikasi, tidak perlu email verifikasi.
                $isNewUser = true;
                $user = User::create([
                    'name' => $googleUser->getName() ?? $googleUser->getNickname() ?? 'Pengguna GrowPOS',
                    'email' => $googleUser->getEmail(),
                    'google_id' => $googleUser->getId(),
                    'password' => Hash::make(Str::random(32)),
                ]);
                if ($googleVerified) {
                    $user->forceFill(['email_verified_at' => now()])->save();
                } else {
                    $user->sendEmailVerificationNotification();
                }
            }

            // 3. Login-kan user & regenerasi sesi
            Auth::login($user, true);
            request()->session()->regenerate();

            // 4. Jika BELUM VERIFIKASI -> Tahan di Halaman Verifikasi
            if (! $user->hasVerifiedEmail()) {
                return redirect()->route('verification.notice')
                    ->with('status', 'verification-link-sent');
            }

            // 5. Jika SUDAH VERIFIKASI tapi belum punya toko
            if (! $user->tenant_id) {
                return redirect()->route('tenants.create')
                    ->with('success', 'Berhasil masuk dengan Google. Lanjutkan dengan menyiapkan bisnis Anda.');
            }

            return redirect()->intended('/dashboard')
                ->with('success', 'Berhasil masuk dengan Google ke GrowPOS.');
        } catch (\Exception $e) {
            Log::error('Google Auth Error: '.$e->getMessage());

            return redirect()->route('login')->with('error', 'Autentikasi Google belum berhasil. Silakan coba lagi.');
        }
    }

    private function googleEmailIsVerified($googleUser): bool
    {
        $raw = method_exists($googleUser, 'getRaw') ? $googleUser->getRaw() : ($googleUser->user ?? []);
        $flag = $raw['email_verified'] ?? $raw['verified_email'] ?? false;

        return $flag === true || $flag === 'true' || $flag === 1 || $flag === '1';
    }
}
