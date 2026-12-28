// Interaksi dropdown profil dan menu navigasi mobile.
// Status login dan data pengguna dirender oleh Laravel Blade.
(function () {

    const userProfile = document.getElementById("navUserProfile");
    const profileToggle = document.getElementById("navProfileToggle");
    const profileDropdown = document.getElementById("navProfileDropdown");
    const logoutBtn = document.getElementById("navLogoutBtn");
    const mobileMenuToggle = document.getElementById("mobileMenuToggle");
    const mobileNavMenu = document.getElementById("mobileNavMenu");
    const mobileMenuIcon = document.getElementById("mobileMenuIcon");

    function closeMobileMenu() {
        if (!mobileNavMenu || !mobileMenuToggle) return;
        mobileNavMenu.classList.add("hidden");
        mobileMenuToggle.setAttribute("aria-expanded", "false");
        if (mobileMenuIcon) {
            mobileMenuIcon.classList.add("fa-bars");
            mobileMenuIcon.classList.remove("fa-xmark");
        }
    }

    if (profileToggle && profileDropdown) {
        profileToggle.addEventListener("click", function (event) {
            event.stopPropagation();
            closeMobileMenu();
            profileDropdown.classList.toggle("hidden");
        });

        document.addEventListener("click", function (event) {
            if (userProfile && !userProfile.contains(event.target)) {
                profileDropdown.classList.add("hidden");
            }
        });
    }

    if (mobileMenuToggle && mobileNavMenu) {
        mobileMenuToggle.addEventListener("click", function (event) {
            event.stopPropagation();
            if (profileDropdown) {
                profileDropdown.classList.add("hidden");
            }
            const willOpen = mobileNavMenu.classList.contains("hidden");
            mobileNavMenu.classList.toggle("hidden", !willOpen);
            mobileMenuToggle.setAttribute("aria-expanded", willOpen ? "true" : "false");
            if (mobileMenuIcon) {
                mobileMenuIcon.classList.toggle("fa-bars", !willOpen);
                mobileMenuIcon.classList.toggle("fa-xmark", willOpen);
            }
        });

        mobileNavMenu.querySelectorAll("a").forEach(function (link) {
            link.addEventListener("click", closeMobileMenu);
        });

        document.addEventListener("click", function (event) {
            if (
                !mobileNavMenu.classList.contains("hidden") &&
                !mobileNavMenu.contains(event.target) &&
                !mobileMenuToggle.contains(event.target)
            ) {
                closeMobileMenu();
            }
        });
    }

    // Logout ditangani oleh form Laravel menggunakan POST.
    if (logoutBtn) {
        logoutBtn.addEventListener("click", function () {
            if (profileDropdown) {
                profileDropdown.classList.add("hidden");
            }
        });
    }

})();
