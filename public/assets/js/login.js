
// Mengambil elemen HTML
const tabCustomer = document.getElementById("tabCustomer");
const tabStaff = document.getElementById("tabStaff");

const emailInput = document.getElementById("emailInput");
const passwordInput = document.getElementById("passwordInput");

const loginTitle = document.getElementById("loginTitle");
const loginSubtitle = document.getElementById("loginSubtitle");

const togglePasswordBtn = document.getElementById("togglePasswordBtn");
const eyeIcon = document.getElementById("eyeIcon");

const loginForm = document.getElementById("loginForm");
const toast = document.getElementById("toast");

// Elemen Sign Up
const registerForm = document.getElementById("registerForm");
const signUpButton = document.getElementById("signUp");
const backToLoginButton = document.getElementById("backToLogin");

// Hidden input untuk role Laravel
const loginRoleInput = document.getElementById("loginRole");

let currentRole = loginRoleInput
    ? loginRoleInput.value || "customer"
    : "customer";

let toastTimer;

// Mengganti tampilan tab
function switchTab(role) {

    currentRole = role;

    // Sinkronisasi role dengan form Laravel
    if (loginRoleInput) {
        loginRoleInput.value = role;
    }

    if (role === "staff") {

        tabStaff.classList.add(
            "border-red-600",
            "bg-white",
            "text-slate-900"
        );

        tabStaff.classList.remove(
            "border-transparent",
            "text-slate-500"
        );

        tabCustomer.classList.remove(
            "border-red-600",
            "bg-white",
            "text-slate-900"
        );

        tabCustomer.classList.add(
            "border-transparent",
            "text-slate-500"
        );

        emailInput.placeholder = "staff@Urban.space";

        loginTitle.textContent = "Staff Portal";
        loginSubtitle.textContent = "Masuk dengan kredensial staf Urban";

    } else {

        tabCustomer.classList.add(
            "border-red-600",
            "bg-white",
            "text-slate-900"
        );

        tabCustomer.classList.remove(
            "border-transparent",
            "text-slate-500"
        );

        tabStaff.classList.remove(
            "border-red-600",
            "bg-white",
            "text-slate-900"
        );

        tabStaff.classList.add(
            "border-transparent",
            "text-slate-500"
        );

        emailInput.placeholder = "john@doe.com";

        loginTitle.textContent = "Login to your account";
        loginSubtitle.textContent = "Enter your credentials below";

    }

}

// Event untuk mengganti tab
if (tabCustomer) {
    tabCustomer.addEventListener("click", function() {
        switchTab("customer");
    });
}

if (tabStaff) {
    tabStaff.addEventListener("click", function() {
        switchTab("staff");
    });
}

// Toggle password Login
if (togglePasswordBtn && passwordInput && eyeIcon) {

    togglePasswordBtn.addEventListener("click", function() {

        if (passwordInput.type === "password") {

            passwordInput.type = "text";

            eyeIcon.classList.remove("fa-eye");
            eyeIcon.classList.add("fa-eye-slash");

        } else {

            passwordInput.type = "password";

            eyeIcon.classList.remove("fa-eye-slash");
            eyeIcon.classList.add("fa-eye");

        }

    });

}

// Menampilkan toast
function showToast(message) {

    if (!toast) return;

    clearTimeout(toastTimer);

    toast.textContent = message;

    toast.classList.remove("hidden");
    toast.classList.add("block");

    toastTimer = setTimeout(function() {

        toast.classList.add("hidden");
        toast.classList.remove("block");

    }, 2500);

}

// Login form
// Form dikirim langsung ke Laravel.
// Tidak menggunakan simulasi sessionStorage/localStorage.

// Forgot Password
const forgotPassword = document.getElementById("forgotPassword");

if (forgotPassword) {

    forgotPassword.addEventListener("click", function(event) {

        event.preventDefault();

        showToast("Fitur reset kata sandi belum tersedia.");

    });

}

// Sign Up
if (signUpButton && loginForm && registerForm) {

    signUpButton.addEventListener("click", function(event) {

        event.preventDefault();

        loginForm.classList.add("hidden");
        registerForm.classList.remove("hidden");

        // Sembunyikan pilihan Staff saat pendaftaran
        if (tabStaff) {
            tabStaff.classList.add("hidden");
        }

        if (tabCustomer) {
            tabCustomer.classList.add("hidden");
        }

        loginTitle.textContent = "Create an Account";
        loginSubtitle.textContent = "Daftar akun Customer Urban Space";

    });

}

// Kembali ke Login
if (backToLoginButton && loginForm && registerForm) {

    backToLoginButton.addEventListener("click", function(event) {

        event.preventDefault();

        registerForm.classList.add("hidden");
        loginForm.classList.remove("hidden");

        // Tampilkan kembali pilihan Customer dan Staff
        if (tabStaff) {
            tabStaff.classList.remove("hidden");
        }

        if (tabCustomer) {
            tabCustomer.classList.remove("hidden");
        }

        // Kembalikan judul sesuai tab yang aktif
        switchTab(currentRole);

    });

}

// Mempertahankan halaman Sign Up jika validasi Laravel gagal
if (registerForm && !registerForm.classList.contains("hidden")) {

    if (loginForm) {
        loginForm.classList.add("hidden");
    }

    if (tabStaff) {
        tabStaff.classList.add("hidden");
    }

    if (tabCustomer) {
        tabCustomer.classList.add("hidden");
    }

    loginTitle.textContent = "Create an Account";
    loginSubtitle.textContent = "Daftar akun Customer Urban Space";

}

// Toggle Password Sign Up
document.querySelectorAll(".toggle-password").forEach(function(button) {

    button.addEventListener("click", function() {

        const targetId = button.dataset.target;
        const input = document.getElementById(targetId);
        const icon = button.querySelector("i");

        if (!input || !icon) return;

        const isPassword = input.type === "password";

        input.type = isPassword ? "text" : "password";

        icon.classList.toggle("fa-eye", !isPassword);
        icon.classList.toggle("fa-eye-slash", isPassword);

    });

});

// Mengatur tampilan tab sesuai role sebelumnya
switchTab(currentRole);
