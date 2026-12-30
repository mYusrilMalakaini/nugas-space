
@extends('layouts.app')

@section('title', 'Login - Urban Space')
@section('body_class', "min-h-screen flex items-center justify-center relative overflow-x-hidden bg-slate-900 font-['Poppins']")

@section('content')
    <!-- Background Image -->
    <img
        src="https://images.unsplash.com/photo-1522071820081-009f0129c71c?auto=format&fit=crop&w=1600&q=85"
        alt="Suasana belajar mahasiswa"
        class="fixed inset-0 h-full w-full object-cover"
    >

    <!-- Background Overlay -->
    <div class="fixed inset-0 bg-black/30 backdrop-blur-[1px]"></div>

    <!-- Back to Home -->
    <a
        href="{{ route('beranda') }}"
        class="fixed left-6 top-6 z-20 inline-flex items-center gap-2 rounded-full border border-white/60 bg-white/90 px-4 py-2 text-sm font-semibold text-slate-800 shadow-lg transition hover:-translate-y-0.5 hover:bg-white hover:text-red-600"
    >
        <i class="fa-solid fa-arrow-left"></i>
        <span>Ke Beranda</span>
    </a>

    @php
        $forgotStep = session('forgot_step');
        $forgotEmail = session('forgot_email', old('email'));
        $isForgot = in_array($forgotStep, ['email', 'otp', 'reset']);
    @endphp

    <!-- Login Wrapper -->
    <main class="relative z-10 mx-4 my-20 w-full max-w-sm">
        <div class="overflow-hidden rounded-2xl border border-white/80 bg-white shadow-2xl">

            <!-- Customer / Staff Tabs -->
            <div
                id="loginTabs"
                class="flex border-b border-slate-200 bg-slate-50 {{ $isForgot || old('form_type') === 'register' ? 'hidden' : '' }}"
            >
                <button
                    type="button"
                    id="tabCustomer"
                    class="tab-btn flex-1 border-b-[3px] border-red-600 bg-white py-3 text-sm font-semibold text-slate-900"
                >
                    Customer
                </button>

                <button
                    type="button"
                    id="tabStaff"
                    class="tab-btn flex-1 border-b-[3px] border-transparent py-3 text-sm font-semibold text-slate-500 transition hover:text-slate-800"
                >
                    Staff
                </button>
            </div>

            <!-- Card Body -->
            <div class="px-7 pb-8 pt-7">

                <!-- Logo & Title -->
                <div class="mb-7 text-center">
                    <div class="mb-3 flex justify-center">
                        <img
                            src="{{ asset('assets/images/logo-urbanspace.png') }}"
                            alt="Urban Space"
                            class="h-8 w-auto object-contain"
                        >
                    </div>

                    <h1 id="loginTitle" class="text-lg font-bold text-slate-800">
                        @if ($forgotStep === 'email')
                            Forgot Password?
                        @elseif ($forgotStep === 'otp')
                            Verify Your Email
                        @elseif ($forgotStep === 'reset')
                            Create New Password
                        @elseif (old('form_type') === 'register')
                            Create an Account
                        @else
                            Login to your account
                        @endif
                    </h1>

                    <p id="loginSubtitle" class="mt-1 text-xs text-slate-400">
                        @if ($forgotStep === 'email')
                            Masukkan email terdaftar untuk menerima kode OTP.
                        @elseif ($forgotStep === 'otp')
                            Masukkan kode OTP yang telah dikirim ke email kamu.
                        @elseif ($forgotStep === 'reset')
                            Buat password baru untuk akun Urban Space kamu.
                        @elseif (old('form_type') === 'register')
                            Daftar akun Customer Urban Space
                        @else
                            Enter your credentials below
                        @endif
                    </p>
                </div>

                <!-- Notification -->
                @if (session('success'))
                    <div class="mb-4 rounded-lg bg-green-50 p-3 text-xs text-green-700">
                        {{ session('success') }}
                    </div>
                @endif

                @if (session('error'))
                    <div class="mb-4 rounded-lg bg-red-50 p-3 text-xs text-red-600">
                        {{ session('error') }}
                    </div>
                @endif

                <!-- LOGIN FORM -->
                <form
                    id="loginForm"
                    action="{{ route('login.process') }}"
                    method="POST"
                    class="{{ $isForgot || old('form_type') === 'register' ? 'hidden' : '' }}"
                >
                    @csrf

                    <input type="hidden" name="role" id="loginRole" value="{{ old('role', 'customer') }}">
                    <input type="hidden" name="form_type" value="login">

                    @if ($errors->any() && !$isForgot && old('form_type') !== 'register')
                        <div class="mb-4 rounded-lg bg-red-50 p-3 text-xs text-red-600">
                            @foreach ($errors->all() as $error)
                                <p>{{ $error }}</p>
                            @endforeach
                        </div>
                    @endif

                    <!-- Email -->
                    <div class="mb-5">
                        <label for="emailInput" class="mb-2 block text-xs font-semibold text-slate-600">
                            Email
                        </label>

                        <div class="flex items-center rounded-lg border border-slate-300 transition focus-within:border-red-500 focus-within:ring-2 focus-within:ring-red-100">
                            <i class="fa-regular fa-envelope ml-3 text-sm text-slate-400"></i>

                            <input
                                type="email"
                                id="emailInput"
                                name="email"
                                value="{{ old('email') }}"
                                placeholder="john@doe.com"
                                required
                                autocomplete="email"
                                class="w-full rounded-lg bg-transparent px-3 py-3 text-sm text-slate-800 outline-none placeholder:text-slate-400"
                            >
                        </div>
                    </div>

                    <!-- Password -->
                    <div class="mb-4">
                        <label for="passwordInput" class="mb-2 block text-xs font-semibold text-slate-600">
                            Password
                        </label>

                        <div class="flex items-center rounded-lg border border-slate-300 transition focus-within:border-red-500 focus-within:ring-2 focus-within:ring-red-100">
                            <i class="fa-solid fa-lock ml-3 text-sm text-slate-400"></i>

                            <input
                                type="password"
                                id="passwordInput"
                                name="password"
                                placeholder="Masukkan password"
                                required
                                autocomplete="current-password"
                                class="w-full rounded-lg bg-transparent px-3 py-3 text-sm text-slate-800 outline-none placeholder:text-slate-400"
                            >

                            <button
                                type="button"
                                id="togglePasswordBtn"
                                class="px-3 text-slate-400 transition hover:text-slate-700"
                                title="Lihat atau sembunyikan password"
                            >
                                <i class="fa-regular fa-eye" id="eyeIcon"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Remember Me & Forgot Password -->
                    <div class="mb-6 flex items-center justify-between text-xs">
                        <label class="flex cursor-pointer items-center gap-2 text-slate-600">
                            <input type="checkbox" id="rememberMe" name="remember" value="1" class="accent-red-600">
                            Remember me
                        </label>

                        <a
                            href="#"
                            id="forgotPassword"
                            class="font-medium text-red-600 transition hover:text-red-700 hover:underline"
                        >
                            Forgot password?
                        </a>
                    </div>

                    <!-- Login Button -->
                    <button
                        type="submit"
                        id="submitBtn"
                        class="w-full rounded-lg bg-red-600 py-3 text-sm font-semibold text-white shadow-md shadow-red-600/20 transition hover:bg-red-700 active:scale-[0.99]"
                    >
                        Login
                    </button>

                    <!-- Divider -->
                    <div class="my-5 flex items-center gap-3">
                        <div class="h-px flex-1 bg-slate-200"></div>
                        <span class="whitespace-nowrap text-xs text-slate-400">
                            Don't have an account?
                        </span>
                        <div class="h-px flex-1 bg-slate-200"></div>
                    </div>

                    <!-- Sign Up Button -->
                    <button
                        type="button"
                        id="signUp"
                        class="block w-full rounded-lg border border-slate-300 py-2.5 text-center text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50"
                    >
                        Sign up
                    </button>
                </form>

                <!-- REGISTER FORM -->
                <form
                    id="registerForm"
                    action="{{ route('register') }}"
                    method="POST"
                    class="{{ old('form_type') === 'register' && !$isForgot ? '' : 'hidden' }}"
                >
                    @csrf

                    <input type="hidden" name="form_type" value="register">

                    <!-- Full Name -->
                    <div class="mb-5">
                        <label for="registerName" class="mb-2 block text-xs font-semibold text-slate-600">
                            Full Name
                        </label>

                        <div class="flex items-center rounded-lg border border-slate-300 transition focus-within:border-red-500 focus-within:ring-2 focus-within:ring-red-100">
                            <i class="fa-regular fa-user ml-3 text-sm text-slate-400"></i>

                            <input
                                type="text"
                                id="registerName"
                                name="name"
                                value="{{ old('name') }}"
                                placeholder="Masukkan nama lengkap"
                                required
                                autocomplete="name"
                                class="w-full rounded-lg bg-transparent px-3 py-3 text-sm text-slate-800 outline-none placeholder:text-slate-400"
                            >
                        </div>
                    </div>

                    <!-- Email -->
                    <div class="mb-5">
                        <label for="registerEmail" class="mb-2 block text-xs font-semibold text-slate-600">
                            Email
                        </label>

                        <div class="flex items-center rounded-lg border border-slate-300 transition focus-within:border-red-500 focus-within:ring-2 focus-within:ring-red-100">
                            <i class="fa-regular fa-envelope ml-3 text-sm text-slate-400"></i>

                            <input
                                type="email"
                                id="registerEmail"
                                name="email"
                                value="{{ old('email') }}"
                                placeholder="john@doe.com"
                                required
                                autocomplete="email"
                                class="w-full rounded-lg bg-transparent px-3 py-3 text-sm text-slate-800 outline-none placeholder:text-slate-400"
                            >
                        </div>
                    </div>

                    <!-- Password -->
                    <div class="mb-5">
                        <label for="registerPassword" class="mb-2 block text-xs font-semibold text-slate-600">
                            Password
                        </label>

                        <div class="flex items-center rounded-lg border border-slate-300 transition focus-within:border-red-500 focus-within:ring-2 focus-within:ring-red-100">
                            <i class="fa-solid fa-lock ml-3 text-sm text-slate-400"></i>

                            <input
                                type="password"
                                id="registerPassword"
                                name="password"
                                placeholder="Minimal 8 karakter"
                                minlength="8"
                                required
                                autocomplete="new-password"
                                class="w-full rounded-lg bg-transparent px-3 py-3 text-sm text-slate-800 outline-none placeholder:text-slate-400"
                            >

                            <button
                                type="button"
                                class="toggle-password px-3 text-slate-400 transition hover:text-slate-700"
                                data-target="registerPassword"
                                title="Lihat atau sembunyikan password"
                            >
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Confirm Password -->
                    <div class="mb-5">
                        <label for="confirmPassword" class="mb-2 block text-xs font-semibold text-slate-600">
                            Confirm Password
                        </label>

                        <div class="flex items-center rounded-lg border border-slate-300 transition focus-within:border-red-500 focus-within:ring-2 focus-within:ring-red-100">
                            <i class="fa-solid fa-lock ml-3 text-sm text-slate-400"></i>

                            <input
                                type="password"
                                id="confirmPassword"
                                name="password_confirmation"
                                placeholder="Ulangi password"
                                minlength="8"
                                required
                                autocomplete="new-password"
                                class="w-full rounded-lg bg-transparent px-3 py-3 text-sm text-slate-800 outline-none placeholder:text-slate-400"
                            >

                            <button
                                type="button"
                                class="toggle-password px-3 text-slate-400 transition hover:text-slate-700"
                                data-target="confirmPassword"
                                title="Lihat atau sembunyikan password"
                            >
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <!-- Validation Errors -->
                    @if ($errors->any() && old('form_type') === 'register')
                        <div class="mb-4 rounded-lg bg-red-50 p-3 text-xs text-red-600">
                            @foreach ($errors->all() as $error)
                                <p>{{ $error }}</p>
                            @endforeach
                        </div>
                    @endif

                    <!-- Create Account -->
                    <button
                        type="submit"
                        class="w-full rounded-lg bg-red-600 py-3 text-sm font-semibold text-white shadow-md shadow-red-600/20 transition hover:bg-red-700 active:scale-[0.99]"
                    >
                        Create Account
                    </button>

                    <!-- Divider -->
                    <div class="my-5 flex items-center gap-3">
                        <div class="h-px flex-1 bg-slate-200"></div>
                        <span class="whitespace-nowrap text-xs text-slate-400">
                            Already have an account?
                        </span>
                        <div class="h-px flex-1 bg-slate-200"></div>
                    </div>

                    <!-- Back to Sign In -->
                    <button
                        type="button"
                        id="backToLogin"
                        class="block w-full rounded-lg border border-slate-300 py-2.5 text-center text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50"
                    >
                        Sign In
                    </button>
                </form>

                <!-- FORGOT PASSWORD: EMAIL FORM -->
                <form
                    id="forgotPasswordForm"
                    action="{{ route('password.email') }}"
                    method="POST"
                    class="{{ $forgotStep === 'email' ? '' : 'hidden' }}"
                >
                    @csrf

                    <div class="mb-5">
                        <label for="forgotEmail" class="mb-2 block text-xs font-semibold text-slate-600">
                            Email Address
                        </label>

                        <div class="flex items-center rounded-lg border border-slate-300 transition focus-within:border-red-500 focus-within:ring-2 focus-within:ring-red-100">
                            <i class="fa-regular fa-envelope ml-3 text-sm text-slate-400"></i>

                            <input
                                type="email"
                                id="forgotEmail"
                                name="email"
                                value="{{ $forgotEmail }}"
                                placeholder="john@doe.com"
                                required
                                autocomplete="email"
                                class="w-full rounded-lg bg-transparent px-3 py-3 text-sm text-slate-800 outline-none placeholder:text-slate-400"
                            >
                        </div>
                    </div>

                    @if ($errors->any() && $forgotStep === 'email')
                        <div class="mb-4 rounded-lg bg-red-50 p-3 text-xs text-red-600">
                            @foreach ($errors->all() as $error)
                                <p>{{ $error }}</p>
                            @endforeach
                        </div>
                    @endif

                    <button
                        type="submit"
                        class="w-full rounded-lg bg-red-600 py-3 text-sm font-semibold text-white shadow-md shadow-red-600/20 transition hover:bg-red-700"
                    >
                        Kirim Kode OTP
                    </button>

                    <button
                        type="button"
                        id="backFromForgot"
                        class="mt-4 block w-full text-center text-xs font-semibold text-slate-500 transition hover:text-red-600"
                    >
                        <i class="fa-solid fa-arrow-left mr-1"></i>
                        Kembali ke Login
                    </button>
                </form>

                <!-- FORGOT PASSWORD: OTP FORM -->
                <form
                    id="verifyOtpForm"
                    action="{{ route('password.verify') }}"
                    method="POST"
                    class="{{ $forgotStep === 'otp' ? '' : 'hidden' }}"
                >
                    @csrf

                    <input
                        type="hidden"
                        name="email"
                        value="{{ $forgotEmail }}"
                    >

                    <div class="mb-5">
                        <label for="otpInput" class="mb-2 block text-xs font-semibold text-slate-600">
                            Kode OTP
                        </label>

                        <input
                            type="text"
                            id="otpInput"
                            name="otp"
                            inputmode="numeric"
                            pattern="[0-9]{6}"
                            maxlength="6"
                            placeholder="Masukkan 6 digit OTP"
                            required
                            autocomplete="one-time-code"
                            class="w-full rounded-lg border border-slate-300 bg-transparent px-4 py-3 text-center text-lg font-bold tracking-[0.5em] text-slate-800 outline-none transition focus:border-red-500 focus:ring-2 focus:ring-red-100"
                        >

                        <p class="mt-2 text-xs text-slate-400">
                            Kode OTP berlaku selama 5 menit.
                        </p>
                    </div>

                    @if ($errors->any() && $forgotStep === 'otp')
                        <div class="mb-4 rounded-lg bg-red-50 p-3 text-xs text-red-600">
                            @foreach ($errors->all() as $error)
                                <p>{{ $error }}</p>
                            @endforeach
                        </div>
                    @endif

                    <button
                        type="submit"
                        class="w-full rounded-lg bg-red-600 py-3 text-sm font-semibold text-white shadow-md shadow-red-600/20 transition hover:bg-red-700"
                    >
                        Verifikasi OTP
                    </button>

                    <button
                        type="button"
                        id="backFromOtp"
                        class="mt-4 block w-full text-center text-xs font-semibold text-slate-500 transition hover:text-red-600"
                    >
                        <i class="fa-solid fa-arrow-left mr-1"></i>
                        Kembali
                    </button>
                </form>

                <!-- FORGOT PASSWORD: RESET PASSWORD FORM -->
                <form
                    id="resetPasswordForm"
                    action="{{ route('password.update') }}"
                    method="POST"
                    class="{{ $forgotStep === 'reset' ? '' : 'hidden' }}"
                >
                    @csrf

                    <div class="mb-5">
                        <label for="newPassword" class="mb-2 block text-xs font-semibold text-slate-600">
                            Password Baru
                        </label>

                        <div class="flex items-center rounded-lg border border-slate-300 transition focus-within:border-red-500 focus-within:ring-2 focus-within:ring-red-100">
                            <i class="fa-solid fa-lock ml-3 text-sm text-slate-400"></i>

                            <input
                                type="password"
                                id="newPassword"
                                name="password"
                                placeholder="Minimal 8 karakter"
                                minlength="8"
                                required
                                autocomplete="new-password"
                                class="w-full rounded-lg bg-transparent px-3 py-3 text-sm text-slate-800 outline-none placeholder:text-slate-400"
                            >

                            <button
                                type="button"
                                class="toggle-password px-3 text-slate-400 transition hover:text-slate-700"
                                data-target="newPassword"
                            >
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="mb-5">
                        <label for="newPasswordConfirmation" class="mb-2 block text-xs font-semibold text-slate-600">
                            Konfirmasi Password Baru
                        </label>

                        <div class="flex items-center rounded-lg border border-slate-300 transition focus-within:border-red-500 focus-within:ring-2 focus-within:ring-red-100">
                            <i class="fa-solid fa-lock ml-3 text-sm text-slate-400"></i>

                            <input
                                type="password"
                                id="newPasswordConfirmation"
                                name="password_confirmation"
                                placeholder="Ulangi password baru"
                                minlength="8"
                                required
                                autocomplete="new-password"
                                class="w-full rounded-lg bg-transparent px-3 py-3 text-sm text-slate-800 outline-none placeholder:text-slate-400"
                            >

                            <button
                                type="button"
                                class="toggle-password px-3 text-slate-400 transition hover:text-slate-700"
                                data-target="newPasswordConfirmation"
                            >
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    @if ($errors->any() && $forgotStep === 'reset')
                        <div class="mb-4 rounded-lg bg-red-50 p-3 text-xs text-red-600">
                            @foreach ($errors->all() as $error)
                                <p>{{ $error }}</p>
                            @endforeach
                        </div>
                    @endif

                    <button
                        type="submit"
                        class="w-full rounded-lg bg-red-600 py-3 text-sm font-semibold text-white shadow-md shadow-red-600/20 transition hover:bg-red-700"
                    >
                        Simpan Password Baru
                    </button>
                </form>

            </div>
        </div>
    </main>

    <!-- Toast Notification -->
    <div
        id="toast"
        role="status"
        aria-live="polite"
        class="fixed bottom-6 left-1/2 z-50 hidden -translate-x-1/2 rounded-lg bg-slate-900 px-5 py-3 text-center text-sm text-white shadow-xl"
    >
        Notifikasi
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/login.js') }}"></script>
@endpush
