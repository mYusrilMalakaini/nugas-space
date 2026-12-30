<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class AuthController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Show Login
    |--------------------------------------------------------------------------
    */

    public function showLogin(): View
    {
        return view('pages.login');
    }

    /*
    |--------------------------------------------------------------------------
    | Register
    |--------------------------------------------------------------------------
    */

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => strtolower($validated['email']),
            'password' => Hash::make($validated['password']),
            'role' => 'customer',
            'points' => 0,
        ]);

        return redirect()
            ->route('login')
            ->with('success', 'Akun berhasil dibuat! Silakan login menggunakan akun kamu.');
    }

    /*
    |--------------------------------------------------------------------------
    | Login
    |--------------------------------------------------------------------------
    */

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
            'role' => 'required|in:customer,staff',
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
            'role.required' => 'Jenis akun tidak valid.',
            'role.in' => 'Jenis akun tidak valid.',
        ]);

        $credentials = [
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => $validated['role'],
        ];

        if (!Auth::attempt(
            $credentials,
            $request->boolean('remember')
        )) {
            return back()
                ->withErrors([
                    'email' => 'Email, password, atau jenis akun tidak sesuai.',
                ])
                ->withInput($request->only('email', 'role'));
        }

        $request->session()->regenerate();

        if ($validated['role'] === 'staff') {
            return redirect()
                ->route('admin.dashboard')
                ->with('success', 'Login berhasil! Selamat datang di Urban Space.');
        }

        return redirect()
            ->intended(route('beranda'))
            ->with('success', 'Login berhasil! Selamat datang di Urban Space.');
    }

    /*
    |--------------------------------------------------------------------------
    | Forgot Password - Kirim OTP
    |--------------------------------------------------------------------------
    */

    public function sendPasswordOtp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => 'required|email',
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $email = strtolower(trim($validated['email']));

        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

        if (!$user) {
            return redirect()
                ->route('login')
                ->with('forgot_step', 'email')
                ->with('forgot_email', $email)
                ->withErrors([
                    'email' => 'Email tidak ditemukan. Pastikan email sudah terdaftar.',
                ]);
        }

        $otp = (string) random_int(100000, 999999);

        try {
            DB::table('password_reset_otps')->updateOrInsert(
                ['email' => $email],
                [
                    'otp_hash' => Hash::make($otp),
                    'expires_at' => Carbon::now()->addMinutes(5),
                    'attempts' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );

            Mail::raw(
                "Halo {$user->name},\n\n"
                . "Kode OTP untuk mengatur ulang password Urban Space kamu adalah:\n\n"
                . "{$otp}\n\n"
                . "Kode ini berlaku selama 5 menit.\n"
                . "Jangan bagikan kode ini kepada siapa pun.\n\n"
                . "Jika kamu tidak meminta reset password, abaikan email ini.",
                function ($message) use ($email) {
                    $message->to($email)
                        ->subject('Kode OTP Reset Password - Urban Space');
                }
            );

            $request->session()->forget([
                'forgot_verified',
                'forgot_verified_email',
                'forgot_verified_at',
            ]);

            return redirect()
                ->route('login')
                ->with('forgot_step', 'otp')
                ->with('forgot_email', $email)
                ->with('success', 'Kode OTP berhasil dikirim. Periksa inbox Gmail kamu.');

        } catch (\Throwable $e) {

            Log::error('Gagal mengirim OTP Urban Space', [
                'email' => $email,
                'error' => $e->getMessage(),
            ]);

            DB::table('password_reset_otps')
                ->where('email', $email)
                ->delete();

            return redirect()
                ->route('login')
                ->with('forgot_step', 'email')
                ->with('forgot_email', $email)
                ->withErrors([
                    'email' => 'Gagal mengirim OTP. Periksa konfigurasi email kamu.',
                ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Forgot Password - Verifikasi OTP
    |--------------------------------------------------------------------------
    */

    public function verifyPasswordOtp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'otp' => 'required|digits:6',
        ], [
            'email.required' => 'Email tidak ditemukan.',
            'otp.required' => 'Kode OTP wajib diisi.',
            'otp.digits' => 'Kode OTP harus terdiri dari 6 digit.',
        ]);

        $email = strtolower(trim($validated['email']));

        $otpData = DB::table('password_reset_otps')
            ->where('email', $email)
            ->first();

        if (!$otpData) {
            return redirect()
                ->route('login')
                ->with('forgot_step', 'email')
                ->with('forgot_email', $email)
                ->withErrors([
                    'otp' => 'Kode OTP tidak ditemukan. Silakan minta kode baru.',
                ]);
        }

        if (Carbon::parse($otpData->expires_at)->isPast()) {
            DB::table('password_reset_otps')
                ->where('email', $email)
                ->delete();

            return redirect()
                ->route('login')
                ->with('forgot_step', 'email')
                ->with('forgot_email', $email)
                ->withErrors([
                    'otp' => 'Kode OTP sudah kedaluwarsa. Silakan minta kode baru.',
                ]);
        }

        if ($otpData->attempts >= 5) {
            DB::table('password_reset_otps')
                ->where('email', $email)
                ->delete();

            return redirect()
                ->route('login')
                ->with('forgot_step', 'email')
                ->with('forgot_email', $email)
                ->withErrors([
                    'otp' => 'Batas percobaan OTP sudah habis. Silakan minta kode baru.',
                ]);
        }

        DB::table('password_reset_otps')
            ->where('email', $email)
            ->increment('attempts');

        if (!Hash::check($validated['otp'], $otpData->otp_hash)) {
            $remaining = max(0, 4 - $otpData->attempts);

            return redirect()
                ->route('login')
                ->with('forgot_step', 'otp')
                ->with('forgot_email', $email)
                ->withErrors([
                    'otp' => "Kode OTP salah. Sisa percobaan: {$remaining}.",
                ]);
        }

        DB::table('password_reset_otps')
            ->where('email', $email)
            ->delete();

        $request->session()->put([
            'forgot_verified' => true,
            'forgot_verified_email' => $email,
            'forgot_verified_at' => now()->timestamp,
        ]);

        return redirect()
            ->route('login')
            ->with('forgot_step', 'reset')
            ->with('forgot_email', $email)
            ->with('success', 'OTP berhasil diverifikasi. Silakan buat password baru.');
    }

    /*
    |--------------------------------------------------------------------------
    | Forgot Password - Reset Password
    |--------------------------------------------------------------------------
    */

    public function resetPassword(Request $request): RedirectResponse
    {
        $verified = $request->session()->get('forgot_verified');
        $email = $request->session()->get('forgot_verified_email');
        $verifiedAt = $request->session()->get('forgot_verified_at');

        if (
            !$verified ||
            !$email ||
            !$verifiedAt ||
            now()->timestamp - $verifiedAt > 600
        ) {
            $request->session()->forget([
                'forgot_verified',
                'forgot_verified_email',
                'forgot_verified_at',
            ]);

            return redirect()
                ->route('login')
                ->with('forgot_step', 'email')
                ->withErrors([
                    'password' => 'Sesi verifikasi OTP sudah berakhir. Silakan minta OTP baru.',
                ]);
        }

        $validated = $request->validate([
            'password' => 'required|string|min:8|confirmed',
        ], [
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

        if (!$user) {
            $request->session()->forget([
                'forgot_verified',
                'forgot_verified_email',
                'forgot_verified_at',
            ]);

            return redirect()
                ->route('login')
                ->withErrors([
                    'email' => 'Akun tidak ditemukan.',
                ]);
        }

        $user->password = Hash::make($validated['password']);
        $user->save();

        $request->session()->forget([
            'forgot_verified',
            'forgot_verified_email',
            'forgot_verified_at',
            'forgot_step',
            'forgot_email',
        ]);

        return redirect()
            ->route('login')
            ->with('success', 'Password berhasil diperbarui! Silakan login menggunakan password baru.');
    }

    /*
    |--------------------------------------------------------------------------
    | Logout
    |--------------------------------------------------------------------------
    */

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'Kamu berhasil logout.');
    }
}
