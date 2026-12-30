
document.addEventListener('DOMContentLoaded', function () {

    // =========================
    // ELEMENT LOGIN
    // =========================
    const tabCustomer = document.getElementById('tabCustomer');
    const tabStaff = document.getElementById('tabStaff');
    const loginTabs = document.getElementById('loginTabs');

    const emailInput = document.getElementById('emailInput');
    const passwordInput = document.getElementById('passwordInput');

    const loginTitle = document.getElementById('loginTitle');
    const loginSubtitle = document.getElementById('loginSubtitle');

    const loginForm = document.getElementById('loginForm');
    const registerForm = document.getElementById('registerForm');

    const signUp = document.getElementById('signUp');
    const backToLogin = document.getElementById('backToLogin');

    const loginRole = document.getElementById('loginRole');

    // Forgot Password
    const forgotPassword = document.getElementById('forgotPassword');
    const forgotPasswordForm = document.getElementById('forgotPasswordForm');
    const verifyOtpForm = document.getElementById('verifyOtpForm');
    const resetPasswordForm = document.getElementById('resetPasswordForm');

    const backFromForgot = document.getElementById('backFromForgot');
    const backFromOtp = document.getElementById('backFromOtp');

    const toast = document.getElementById('toast');

    // =========================
    // ELEMENT REGISTER
    // =========================
    const registerPassword = document.getElementById('registerPassword');
    const confirmPassword = document.getElementById('confirmPassword');

    // =========================
    // STATE
    // =========================
    let currentRole = loginRole ? loginRole.value : 'customer';

    const forgotForms = [
        forgotPasswordForm,
        verifyOtpForm,
        resetPasswordForm
    ];

    // =========================
    // HELPER FORM
    // =========================
    function hideForgotForms() {
        forgotForms.forEach(function (form) {
            if (form) {
                form.classList.add('hidden');
            }
        });
    }

    function hideAllForms() {
        if (loginForm) loginForm.classList.add('hidden');
        if (registerForm) registerForm.classList.add('hidden');

        hideForgotForms();
    }

    function showLoginTabs(show) {
        if (!loginTabs) return;

        loginTabs.classList.toggle('hidden', !show);
    }

    // =========================
    // SWITCH CUSTOMER / STAFF
    // =========================
    function switchTab(role) {
        currentRole = role;

        if (loginRole) {
            loginRole.value = role;
        }

        if (tabCustomer) {
            tabCustomer.classList.toggle('active', role === 'customer');
            tabCustomer.classList.toggle('inactive', role !== 'customer');
        }

        if (tabStaff) {
            tabStaff.classList.toggle('active', role === 'staff');
            tabStaff.classList.toggle('inactive', role !== 'staff');
        }

        if (emailInput) {
            emailInput.placeholder = role === 'staff'
                ? 'Email Staff'
                : 'Email Customer';
        }

        if (loginTitle) {
            loginTitle.textContent = role === 'staff'
                ? 'Login Staff'
                : 'Welcome Back!';
        }

        if (loginSubtitle) {
            loginSubtitle.textContent = role === 'staff'
                ? 'Masuk ke akun staff Urban Space'
                : 'Login untuk melanjutkan ke Urban Space';
        }
    }

    if (tabCustomer) {
        tabCustomer.addEventListener('click', function () {
            switchTab('customer');
        });
    }

    if (tabStaff) {
        tabStaff.addEventListener('click', function () {
            switchTab('staff');
        });
    }

    // =========================
    // TOGGLE PASSWORD
    // =========================
    document.querySelectorAll('.toggle-password').forEach(function (button) {
        button.addEventListener('click', function () {
            const targetId = button.dataset.target;
            const input = document.getElementById(targetId);

            if (!input) return;

            input.type = input.type === 'password'
                ? 'text'
                : 'password';
        });
    });

    // Support toggle password login lama
    const togglePasswordBtn = document.getElementById('togglePasswordBtn');

    if (
        togglePasswordBtn &&
        !togglePasswordBtn.classList.contains('toggle-password')
    ) {
        togglePasswordBtn.addEventListener('click', function () {
            if (!passwordInput) return;

            passwordInput.type = passwordInput.type === 'password'
                ? 'text'
                : 'password';
        });
    }

    // =========================
    // TOAST
    // =========================
    function showToast(message, type = 'success') {
        if (!toast) return;

        toast.textContent = message;
        toast.classList.remove('hidden', 'success', 'error');
        toast.classList.add(type);

        setTimeout(function () {
            toast.classList.add('hidden');
        }, 3000);
    }

    // =========================
    // FORGOT PASSWORD
    // =========================
    function showForgotStep(step) {
        hideAllForms();
        showLoginTabs(false);

        if (step === 'email' && forgotPasswordForm) {
            forgotPasswordForm.classList.remove('hidden');

            if (loginTitle) {
                loginTitle.textContent = 'Forgot Password?';
            }

            if (loginSubtitle) {
                loginSubtitle.textContent =
                    'Masukkan email akun kamu untuk menerima kode OTP.';
            }

            const input = document.getElementById('forgotEmail');

            if (input) {
                input.focus();
            }
        }

        if (step === 'otp' && verifyOtpForm) {
            verifyOtpForm.classList.remove('hidden');

            if (loginTitle) {
                loginTitle.textContent = 'Verifikasi OTP';
            }

            if (loginSubtitle) {
                loginSubtitle.textContent =
                    'Masukkan 6 digit kode OTP yang dikirim ke email kamu.';
            }

            const input = document.getElementById('otp');

            if (input) {
                input.focus();
            }
        }

        if (step === 'reset' && resetPasswordForm) {
            resetPasswordForm.classList.remove('hidden');

            if (loginTitle) {
                loginTitle.textContent = 'Buat Password Baru';
            }

            if (loginSubtitle) {
                loginSubtitle.textContent =
                    'Masukkan password baru untuk akun kamu.';
            }
        }
    }

    // Klik Forgot Password
    if (forgotPassword) {
        forgotPassword.addEventListener('click', function (event) {
            event.preventDefault();

            showForgotStep('email');
        });
    }

    // Kembali dari form email ke Login
    if (backFromForgot) {
        backFromForgot.addEventListener('click', function () {
            hideAllForms();

            if (loginForm) {
                loginForm.classList.remove('hidden');
            }

            showLoginTabs(true);
            switchTab(currentRole);
        });
    }

    // Kembali dari OTP ke form email
    if (backFromOtp) {
        backFromOtp.addEventListener('click', function () {
            showForgotStep('email');
        });
    }

    // =========================
    // VALIDASI INPUT OTP
    // =========================
    const otpInput = document.getElementById('otp');

    if (otpInput) {
        otpInput.addEventListener('input', function () {
            otpInput.value = otpInput.value
                .replace(/\D/g, '')
                .slice(0, 6);
        });
    }

    // =========================
    // SIGN UP
    // =========================
    if (signUp) {
        signUp.addEventListener('click', function () {
            hideAllForms();

            if (registerForm) {
                registerForm.classList.remove('hidden');
            }

            showLoginTabs(false);

            if (loginTitle) {
                loginTitle.textContent = 'Create Account';
            }

            if (loginSubtitle) {
                loginSubtitle.textContent =
                    'Daftar untuk mulai menggunakan Urban Space';
            }
        });
    }

    // Kembali dari Register ke Login
    if (backToLogin) {
        backToLogin.addEventListener('click', function () {
            hideAllForms();

            if (loginForm) {
                loginForm.classList.remove('hidden');
            }

            showLoginTabs(true);
            switchTab(currentRole);
        });
    }

    // =========================
    // VALIDASI REGISTER
    // =========================
    if (registerForm) {
        registerForm.addEventListener('submit', function (event) {
            if (
                registerPassword &&
                confirmPassword &&
                registerPassword.value !== confirmPassword.value
            ) {
                event.preventDefault();

                showToast(
                    'Konfirmasi password tidak cocok.',
                    'error'
                );

                confirmPassword.focus();
            }
        });
    }

    // =========================
    // INITIAL VIEW
    // =========================
    const initialForgotStep =
        document.body.dataset.forgotStep || '';

    const isRegisterVisible =
        registerForm &&
        !registerForm.classList.contains('hidden');

    if (['email', 'otp', 'reset'].includes(initialForgotStep)) {

        // Tampilkan tahap sesuai session Laravel
        showForgotStep(initialForgotStep);

    } else if (isRegisterVisible) {

        showLoginTabs(false);

    } else {

        hideForgotForms();

        if (loginForm) {
            loginForm.classList.remove('hidden');
        }

        showLoginTabs(true);
        switchTab(currentRole);
    }

});
