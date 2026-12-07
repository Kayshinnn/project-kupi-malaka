<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Tampilan Halaman Login Khusus SIPIKA (FR-12)
     */
    public function showLoginForm()
    {
        // Pastikan akun default (Admin, Owner, Dapur) dan struktur kolom users selalu tersedia di database
        self::ensureUsersExist();

        return view('auth.login');
    }

    /**
     * Memastikan user default dan kolom role selalu ada di database
     */
    public static function ensureUsersExist(): void
    {
        try {
            // 1. Cek / tambah kolom role di tabel users jika belum ada
            if (\Illuminate\Support\Facades\Schema::hasTable('users')) {
                if (!\Illuminate\Support\Facades\Schema::hasColumn('users', 'role')) {
                    \Illuminate\Support\Facades\Schema::table('users', function ($table) {
                        $table->string('role')->default('admin')->after('password');
                    });
                }

                // 2. Akun Dapur (Koki & Barista)
                $dapur = DB::table('users')->where('email', 'dapur@kupimalaka.com')->first();
                if (!$dapur) {
                    DB::table('users')->insert([
                        'name' => 'Dapur Kupi Malaka',
                        'email' => 'dapur@kupimalaka.com',
                        'password' => Hash::make('dapur123'),
                        'role' => 'dapur',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } else {
                    DB::table('users')->where('email', 'dapur@kupimalaka.com')->update([
                        'password' => Hash::make('dapur123'),
                        'role' => 'dapur',
                        'updated_at' => now(),
                    ]);
                }

                // 3. Akun Admin Kasir
                $admin = DB::table('users')->where('email', 'admin@kupimalaka.com')->first();
                if (!$admin) {
                    DB::table('users')->insert([
                        'name' => 'Admin Kasir',
                        'email' => 'admin@kupimalaka.com',
                        'password' => Hash::make('admin123'),
                        'role' => 'admin',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                // 4. Akun Owner Portal
                $owner = DB::table('users')->where('email', 'owner@kupimalaka.com')->first();
                if (!$owner) {
                    DB::table('users')->insert([
                        'name' => 'Owner Kupi Malaka',
                        'email' => 'owner@kupimalaka.com',
                        'password' => Hash::make('owner123'),
                        'role' => 'owner',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('ensureUsersExist error: ' . $e->getMessage());
        }
    }

    /**
     * Proses Login Pengguna SIPIKA (FR-13 - Role berbasis akun)
     */
    public function login(Request $request)
    {
        // Pastikan akun default (Admin, Owner, Dapur) dan struktur kolom users selalu tersedia di database
        self::ensureUsersExist();

        $request->validate([
            'email' => 'required|string',
            'password' => 'required|string',
        ], [
            'email.required' => 'Email atau Username wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.'
        ]);

        $loginInput = trim($request->input('email'));
        $password = $request->input('password');

        // Cari user berdasarkan email atau username
        $user = DB::table('users')
            ->where('email', $loginInput)
            ->orWhere('name', $loginInput)
            ->first();

        if ($user && Hash::check($password, $user->password)) {
            // Login manual session
            Auth::loginUsingId($user->id);
            $request->session()->regenerate();

            // Redirect otomatis sesuai hak akses akun (FR-13 & PRD KDS)
            if ($user->role === 'owner') {
                return redirect()->route('owner.dashboard')->with('success', 'Selamat datang di Portal Owner Kupi Malaka.');
            } elseif ($user->role === 'dapur') {
                return redirect()->route('kitchen.index')->with('success', 'Selamat datang di Kitchen Display System (KDS) Kupi Malaka.');
            } else {
                return redirect()->route('admin.dashboard')->with('success', 'Selamat datang di Terminal Kasir Kupi Malaka.');
            }
        }

        return back()->withInput()->with('error', 'Username atau Password salah');
    }

    /**
     * Logout SIPIKA
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing')->with('success', 'Anda telah berhasil keluar dari sistem SIPIKA.');
    }

    /**
     * Step 1 Lupa Password: Pilih Akun SIPIKA + Verifikasi Kecocokan Akun Google -> Kirim OTP
     */
    public function verifyGoogleForReset(Request $request)
    {
        $request->validate([
            'account_email' => 'required|email',
            'google_email' => 'required|email',
        ], [
            'account_email.required' => 'Pilih akun SIPIKA yang ingin diganti kata sandinya.',
            'google_email.required' => 'Masukkan alamat email Google verifikasi.',
        ]);

        $accountEmail = strtolower(trim($request->input('account_email')));
        $googleEmail = strtolower(trim($request->input('google_email')));

        $user = DB::table('users')->whereRaw('LOWER(email) = ?', [$accountEmail])->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Akun SIPIKA yang dipilih tidak ditemukan.'
            ], 404);
        }

        if (empty($user->google_email)) {
            return response()->json([
                'success' => false,
                'message' => "Akun {$user->email} belum dikaitkan dengan akun Google pemulihan. Hubungi Owner untuk menautkan email Google."
            ], 422);
        }

        if (strtolower(trim($user->google_email)) !== $googleEmail) {
            return response()->json([
                'success' => false,
                'message' => "Akun Google tidak sesuai dengan akun {$user->email}. Pastikan Anda memasukkan akun Google yang tertaut."
            ], 422);
        }

        // Generate 6-digit OTP token & simpan di session (berlaku 10 menit)
        $otp = str_pad((string) rand(100000, 999999), 6, '0', STR_PAD_LEFT);
        session([
            'google_reset_user_id' => $user->id,
            'google_reset_account_email' => $user->email,
            'google_reset_google_email' => $user->google_email,
            'google_reset_otp' => $otp,
            'google_reset_otp_verified' => false,
            'google_reset_expires' => now()->addMinutes(10)->timestamp,
        ]);

        $mailSent = false;
        try {
            \Illuminate\Support\Facades\Mail::raw(
                "Halo {$user->name},\n\nAnda meminta perubahan kata sandi untuk akun SIPIKA: {$user->email}.\n\nToken OTP Verifikasi Anda adalah: {$otp}\n\nSalin kode 6-digit di atas ke kolom verifikasi SIPIKA. Berlaku selama 10 menit.",
                function ($message) use ($user) {
                    $message->to($user->google_email)
                        ->subject('Token OTP Reset Kata Sandi - SIPIKA Kupi Malaka');
                }
            );
            $mailSent = config('mail.default') !== 'log';
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Gagal mengirim email OTP: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => $mailSent
                ? "Token OTP 6-digit telah dikirim ke Gmail {$user->google_email}. Silakan cek kotak masuk Anda."
                : "Akun Google cocok ({$user->google_email}). Token OTP telah dibuat (SMTP belum aktif di .env).",
            'user_name' => $user->name,
            'account_email' => $user->email,
            'google_email' => $user->google_email,
            'role' => strtoupper($user->role),
            'mail_sent' => $mailSent,
            'demo_otp' => $mailSent ? null : $otp,
        ]);
    }

    /**
     * Step 2 Lupa Password: Validasi Token OTP 6-Digit sebelum membuka form Password Baru
     */
    public function verifyOtpForReset(Request $request)
    {
        $request->validate([
            'otp_code' => 'required|string|size:6',
        ], [
            'otp_code.required' => 'Masukkan token OTP 6-digit.',
            'otp_code.size' => 'Token OTP harus terdiri dari 6 digit angka.',
        ]);

        $sessionUserId = session('google_reset_user_id');
        $sessionOtp = session('google_reset_otp');
        $expires = session('google_reset_expires', 0);

        if (!$sessionUserId || !$sessionOtp) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi verifikasi tidak ditemukan. Silakan ulangi dari langkah 1.'
            ], 422);
        }

        if (now()->timestamp > $expires) {
            return response()->json([
                'success' => false,
                'message' => 'Token OTP telah kedaluwarsa. Silakan minta token baru.'
            ], 422);
        }

        if (trim($request->input('otp_code')) !== $sessionOtp) {
            return response()->json([
                'success' => false,
                'message' => 'Token OTP salah. Pastikan kode yang disalin dari Gmail sudah benar.'
            ], 422);
        }

        session(['google_reset_otp_verified' => true]);

        return response()->json([
            'success' => true,
            'message' => 'Token OTP valid! Silakan buat kata sandi baru Anda.',
            'account_email' => session('google_reset_account_email'),
        ]);
    }

    /**
     * Step 3 Lupa Password: Simpan Kata Sandi Baru & Konfirmasi Kata Sandi
     */
    public function resetPasswordWithGoogle(Request $request)
    {
        $request->validate([
            'new_password' => 'required|string|min:6|confirmed',
        ], [
            'new_password.required' => 'Kata sandi baru wajib diisi.',
            'new_password.min' => 'Kata sandi baru minimal 6 karakter.',
            'new_password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $sessionUserId = session('google_reset_user_id');
        $otpVerified = session('google_reset_otp_verified', false);
        $expires = session('google_reset_expires', 0);

        if (!$sessionUserId || !$otpVerified) {
            return response()->json([
                'success' => false,
                'message' => 'Verifikasi token OTP belum selesai. Silakan verifikasi OTP terlebih dahulu.'
            ], 422);
        }

        if (now()->timestamp > $expires) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi reset telah kedaluwarsa. Silakan ulangi proses verifikasi.'
            ], 422);
        }

        $accountEmail = session('google_reset_account_email');

        DB::table('users')->where('id', $sessionUserId)->update([
            'password' => Hash::make($request->input('new_password')),
            'email_verified_at' => now(),
            'updated_at' => now(),
        ]);

        session()->forget([
            'google_reset_user_id',
            'google_reset_account_email',
            'google_reset_google_email',
            'google_reset_otp',
            'google_reset_otp_verified',
            'google_reset_expires',
        ]);

        return response()->json([
            'success' => true,
            'message' => "Kata sandi untuk {$accountEmail} berhasil diperbarui! Silakan masuk dengan kata sandi baru.",
            'account_email' => $accountEmail,
        ]);
    }
}
