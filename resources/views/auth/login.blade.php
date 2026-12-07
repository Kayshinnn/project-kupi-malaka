<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Login SIPIKA — Kupi Malaka</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}?v=2">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=2">
    <link rel="apple-touch-icon" href="{{ asset('favicon.png') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/font.css') }}">
    <link rel="stylesheet" href="{{ asset('css/malaka-v3.css') }}">
    <script src="{{ asset('js/tailwindcss.js') }}"></script>
    <script defer src="{{ asset('js/malaka-motion.js') }}"></script>
</head>
<body class="min-h-screen bg-[#FAF8F5] text-[#1E1B18] flex flex-col antialiased">

    <!-- Structured Top Navigation Bar with Capsule Back Button (PRD Section 4A #4) -->
    <header class="border-b border-[#E6E1D8] bg-[#FAF8F5]">
        <div class="max-w-[1160px] mx-auto px-5 md:px-8 h-[72px] flex items-center justify-between">
            <a href="{{ route('landing') }}" class="flex items-center gap-3">
                <img src="{{ asset('images/logo-km.jpg') }}" alt="Kupi Malaka" class="w-9 h-9 rounded-full object-contain bg-white border border-[#E6E1D8] p-1">
                <span class="text-[16px] font-semibold text-[#1E1B18]">Kupi Malaka</span>
            </a>

            <a href="{{ route('landing') }}" class="btn-back">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/></svg>
                Beranda
            </a>
        </div>
    </header>

    <!-- Main Centered Warm Surface Form -->
    <main class="section-ornamented flex-1 flex items-center justify-center px-5 py-12">
        <div class="w-full max-w-[440px]">
            <div class="mb-8 space-y-2">
                <p class="text-[13px] font-medium text-[#8A8279]">Portal Internal SIPIKA</p>
                <h1 class="text-[30px] font-semibold text-[#1E1B18] leading-[1.2] tracking-[-0.02em]">Masuk ke Akun Anda</h1>
                <p class="text-[15px] text-[#5C564F]">Gunakan akun staf terdaftar untuk mengakses kasir, dapur, atau dashboard owner.</p>
            </div>

            @if(auth()->check())
                @php
                    $targetDashboard = route('admin.dashboard');
                    if (auth()->user()->role === 'owner') $targetDashboard = route('owner.dashboard');
                    elseif (auth()->user()->role === 'dapur') $targetDashboard = route('kitchen.index');
                @endphp
                <div class="mb-6 p-4 rounded-2xl bg-[#F2EFE9] border border-[#E6E1D8] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="text-[14px]">
                        <span class="text-[#5C564F]">Sesi aktif:</span>
                        <strong class="text-[#1E1B18]">{{ auth()->user()->name }}</strong>
                        <span class="text-[12px] text-[#8A8279] ml-1">({{ ucfirst(auth()->user()->role) }})</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ $targetDashboard }}" class="btn-primary !min-h-[36px] !py-2 !px-4 !text-[13px]">Buka Dashboard</a>
                        <a href="{{ route('logout') }}" class="btn-back">Keluar</a>
                    </div>
                </div>
            @endif

            @if(session('error'))
                <div class="mb-6 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-[14px] font-medium">
                    {{ session('error') }}
                </div>
            @endif
            @if(session('success'))
                <div class="mb-6 p-4 rounded-2xl bg-[#F2EFE9] border border-[#082894]/30 text-[#1E1B18] text-[14px] font-medium">
                    {{ session('success') }}
                </div>
            @endif

            <div class="relative bg-[#FFFFFF] border border-[#E6E1D8] rounded-2xl p-6 sm:p-8">
                <!-- Ornamen Monoline Halus di Sudut Kanan Atas Panel Login -->
                <div class="ornament-svg absolute -top-7 -right-6 z-10 w-[56px] md:w-[80px]" aria-hidden="true">
                    {!! file_get_contents(public_path('assets/svg/ornament-coffee-branch.svg')) !!}
                </div>
                <form action="{{ route('login.submit') }}" method="POST" class="space-y-5">
                    @csrf
                    <div>
                        <label for="email" class="block text-[13px] font-medium text-[#5C564F] mb-2">Email / Username Akun</label>
                        <input type="text" name="email" id="email" required value="{{ old('email') }}" placeholder="Masukkan Akun Anda" class="input-warm">
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label for="password" class="block text-[13px] font-medium text-[#5C564F]">Kata Sandi</label>
                            <button type="button" onclick="openForgotModal()" class="text-[13px] font-medium text-[#082894] hover:underline">
                                Lupa Kata Sandi?
                            </button>
                        </div>
                        <input type="password" name="password" id="password" required placeholder="Masukkan Password Anda" class="input-warm">
                    </div>

                    <div class="pt-2">
                        <button type="submit" class="btn-primary w-full">Masuk Sekarang</button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <!-- Modal Reset Kata Sandi via Google (3 Langkah, Warm Light) -->
    <div id="forgotModal" class="fixed inset-0 bg-[#1E1B18]/40 backdrop-blur-xs z-50 hidden items-center justify-center p-4">
        <div class="bg-[#FFFFFF] border border-[#E6E1D8] rounded-2xl max-w-md w-full p-6 sm:p-8 relative">
            <div class="flex items-start justify-between gap-4 mb-5">
                <div>
                    <h2 class="text-[20px] font-semibold text-[#1E1B18]">Reset Kata Sandi via Google</h2>
                    <p class="text-[13px] text-[#5C564F] mt-1">Verifikasi akun Google tertaut untuk mengatur ulang sandi.</p>
                </div>
                <button type="button" onclick="closeForgotModal()" class="w-9 h-9 rounded-full bg-[#F2EFE9] border border-[#E6E1D8] flex items-center justify-center text-[#1E1B18]" aria-label="Tutup">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <!-- Stepper -->
            <div class="grid grid-cols-3 gap-2 mb-6 text-[12px] font-medium text-center">
                <div id="pillStep1" class="py-2 rounded-full bg-[#082894] text-white">1. Akun</div>
                <div id="pillStep2" class="py-2 rounded-full bg-[#F2EFE9] text-[#5C564F]">2. Token OTP</div>
                <div id="pillStep3" class="py-2 rounded-full bg-[#F2EFE9] text-[#5C564F]">3. Sandi Baru</div>
            </div>

            <div id="forgotAlert" class="hidden mb-4 p-3.5 rounded-xl text-[13px] font-medium"></div>

            <!-- Step 1 -->
            <div id="forgotStep1" class="space-y-4">
                <div>
                    <label class="block text-[13px] font-medium text-[#5C564F] mb-1.5">Email Akun SIPIKA</label>
                    <input type="email" id="accountEmailSelect" placeholder="Masukkan email akun SIPIKA Anda" class="input-warm">
                </div>
                <div>
                    <label class="block text-[13px] font-medium text-[#5C564F] mb-1.5">Akun Google Verifikasi</label>
                    <input type="email" id="googleEmailInput" placeholder="Masukkan alamat Gmail yang tertaut" class="input-warm">
                </div>
                <button type="button" onclick="verifyGoogleEmail()" id="btnVerifyGoogle" class="btn-primary w-full">
                    Verifikasi &amp; Kirim Token OTP
                </button>
            </div>

            <!-- Step 2 -->
            <div id="forgotStep2" class="hidden space-y-4">
                <div class="p-4 rounded-xl bg-[#F2EFE9] border border-[#E6E1D8] text-[13px] space-y-1">
                    <div class="font-semibold text-[#1E1B18]">Akun Google Terverifikasi</div>
                    <div id="verifiedUserInfo" class="text-[#5C564F]"></div>
                    <div id="demoOtpDisplay" class="pt-1 font-medium text-[#082894]"></div>
                </div>
                <div>
                    <label class="block text-[13px] font-medium text-[#5C564F] mb-1.5">Token OTP 6-Digit</label>
                    <input type="text" id="otpCodeInput" maxlength="6" placeholder="000000" class="input-warm text-center text-[18px] tracking-[0.35em] font-semibold">
                </div>
                <div class="flex gap-2">
                    <button type="button" onclick="goToForgotStep(1)" class="btn-secondary">Kembali</button>
                    <button type="button" onclick="verifyOtpToken()" id="btnVerifyOtp" class="btn-primary flex-1">Verifikasi OTP</button>
                </div>
            </div>

            <!-- Step 3 -->
            <div id="forgotStep3" class="hidden space-y-4">
                <div class="p-3.5 rounded-xl bg-[#F2EFE9] border border-[#E6E1D8] text-[13px] text-[#1E1B18]">
                    Token OTP valid. Atur kata sandi baru untuk <strong id="resetTargetEmail"></strong>.
                </div>
                <div>
                    <label class="block text-[13px] font-medium text-[#5C564F] mb-1.5">Kata Sandi Baru</label>
                    <input type="password" id="newPasswordInput" placeholder="Minimal 6 karakter" class="input-warm">
                </div>
                <div>
                    <label class="block text-[13px] font-medium text-[#5C564F] mb-1.5">Konfirmasi Kata Sandi Baru</label>
                    <input type="password" id="confirmPasswordInput" placeholder="Ulangi kata sandi baru" class="input-warm">
                </div>
                <button type="button" onclick="submitNewPassword()" id="btnResetPassword" class="btn-primary w-full">
                    Simpan Kata Sandi Baru
                </button>
            </div>
        </div>
    </div>

    <script>
        let verifiedAccountEmail = '';
        function goToForgotStep(step) {
            [1, 2, 3].forEach(n => {
                document.getElementById('forgotStep' + n).classList.toggle('hidden', n !== step);
                const pill = document.getElementById('pillStep' + n);
                pill.className = n === step
                    ? 'py-2 rounded-full bg-[#082894] text-white'
                    : (n < step ? 'py-2 rounded-full bg-[#E6E1D8] text-[#1E1B18]' : 'py-2 rounded-full bg-[#F2EFE9] text-[#5C564F]');
            });
            document.getElementById('forgotAlert').classList.add('hidden');
        }
        function openForgotModal() {
            const m = document.getElementById('forgotModal');
            m.classList.remove('hidden'); m.classList.add('flex');
            document.getElementById('otpCodeInput').value = '';
            document.getElementById('newPasswordInput').value = '';
            document.getElementById('confirmPasswordInput').value = '';
            goToForgotStep(1);
        }
        function closeForgotModal() {
            const m = document.getElementById('forgotModal');
            m.classList.add('hidden'); m.classList.remove('flex');
        }
        function showForgotAlert(msg, isSuccess = false) {
            const el = document.getElementById('forgotAlert');
            el.textContent = msg;
            el.className = isSuccess
                ? 'mb-4 p-3.5 rounded-xl text-[13px] font-medium bg-[#F2EFE9] border border-[#082894]/30 text-[#1E1B18]'
                : 'mb-4 p-3.5 rounded-xl text-[13px] font-medium bg-red-50 border border-red-200 text-red-800';
            el.classList.remove('hidden');
        }
        async function verifyGoogleEmail() {
            const accountEmail = document.getElementById('accountEmailSelect').value.trim();
            const googleEmail = document.getElementById('googleEmailInput').value.trim();
            if (!accountEmail || !googleEmail) { showForgotAlert('Harap isi email akun SIPIKA dan alamat Gmail verifikasi Anda.'); return; }
            const btn = document.getElementById('btnVerifyGoogle'); btn.disabled = true;
            try {
                const res = await fetch("{{ route('password.google.verify') }}", {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify({ account_email: accountEmail, google_email: googleEmail })
                });
                const data = await res.json();
                if (!res.ok || !data.success) { showForgotAlert(data.message || 'Gagal memverifikasi kecocokan akun Google.'); return; }
                verifiedAccountEmail = data.account_email;
                document.getElementById('verifiedUserInfo').textContent = `${data.account_email} — ${data.google_email}`;
                document.getElementById('demoOtpDisplay').textContent = data.mail_sent
                    ? `Token OTP dikirim ke Gmail: ${data.google_email}`
                    : `Token OTP (SMTP lokal/log): ${data.demo_otp}`;
                goToForgotStep(2);
            } catch (e) { showForgotAlert('Terjadi kesalahan jaringan.'); } finally { btn.disabled = false; }
        }
        async function verifyOtpToken() {
            const otp = document.getElementById('otpCodeInput').value.trim();
            if (otp.length !== 6) { showForgotAlert('Masukkan 6 digit token OTP yang Anda terima di Gmail.'); return; }
            const btn = document.getElementById('btnVerifyOtp'); btn.disabled = true;
            try {
                const res = await fetch("{{ route('password.google.otp') }}", {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify({ otp_code: otp })
                });
                const data = await res.json();
                if (!res.ok || !data.success) { showForgotAlert(data.message || 'Token OTP tidak valid.'); return; }
                document.getElementById('resetTargetEmail').textContent = data.account_email || verifiedAccountEmail;
                goToForgotStep(3);
            } catch (e) { showForgotAlert('Terjadi kesalahan jaringan.'); } finally { btn.disabled = false; }
        }
        async function submitNewPassword() {
            const pass = document.getElementById('newPasswordInput').value;
            const confirm = document.getElementById('confirmPasswordInput').value;
            const btn = document.getElementById('btnResetPassword'); btn.disabled = true;
            try {
                const res = await fetch("{{ route('password.google.reset') }}", {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify({ new_password: pass, new_password_confirmation: confirm })
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    showForgotAlert(data.errors ? Object.values(data.errors).flat().join(' ') : (data.message || 'Gagal mereset kata sandi.'));
                    return;
                }
                showForgotAlert(data.message, true);
                setTimeout(() => {
                    closeForgotModal();
                    document.getElementById('email').value = data.account_email || verifiedAccountEmail;
                    document.getElementById('password').value = '';
                    document.getElementById('password').focus();
                }, 1400);
            } catch (e) { showForgotAlert('Terjadi kesalahan jaringan.'); } finally { btn.disabled = false; }
        }
        window.addEventListener('DOMContentLoaded', () => {
            if (new URLSearchParams(window.location.search).get('forgot') === '1') openForgotModal();
        });
    </script>
</body>
</html>
