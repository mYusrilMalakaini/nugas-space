// Interaksi dropdown profil.
// Status login dan data pengguna dirender oleh Laravel Blade.
(function () {

    const joinBtn = document.getElementById("navJoinBtn");
    const userProfile = document.getElementById("navUserProfile");
    const profileToggle = document.getElementById("navProfileToggle");
    const profileDropdown = document.getElementById("navProfileDropdown");
    const logoutBtn = document.getElementById("navLogoutBtn");
    const adminPanelLink = document.getElementById("navAdminPanelLink");

    // Status autentikasi ditangani oleh Laravel Blade.
    // JavaScript hanya mengatur interaksi dropdown.

    if (profileToggle && profileDropdown) {

        profileToggle.addEventListener("click", function (event) {

            event.stopPropagation();

            profileDropdown.classList.toggle("hidden");

        });

        document.addEventListener("click", function (event) {

            if (userProfile && !userProfile.contains(event.target)) {

                profileDropdown.classList.add("hidden");

            }

        });

    }

    // Logout ditangani oleh form Laravel menggunakan POST.
    // Tombol logout tidak menghapus session secara manual.
    if (logoutBtn) {

        logoutBtn.addEventListener("click", function () {

            if (profileDropdown) {
                profileDropdown.classList.add("hidden");
            }

        });

    }

})();
