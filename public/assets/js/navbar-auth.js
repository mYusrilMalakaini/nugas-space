(function () {
    const joinBtn = document.getElementById("navJoinBtn");
    const userProfile = document.getElementById("navUserProfile");
    const profileToggle = document.getElementById("navProfileToggle");
    const profileDropdown = document.getElementById("navProfileDropdown");
    const logoutBtn = document.getElementById("navLogoutBtn");
    const adminPanelLink = document.getElementById("navAdminPanelLink");

    if (!joinBtn || !userProfile) return;

    function getAuthSession() {
        const email = sessionStorage.getItem("UrbanEmail") || localStorage.getItem("UrbanEmail");
        const role = sessionStorage.getItem("UrbanRole") || localStorage.getItem("UrbanRole") || "customer";
        const storedName = sessionStorage.getItem("UrbanUsername") || localStorage.getItem("UrbanUsername");

        if (!email) return null;

        let username = storedName;
        if (!username) {
            const rawPrefix = email.split("@")[0] || "Pengguna";
            username = rawPrefix
                .replace(/[._-]+/g, " ")
                .trim()
                .replace(/\b\w/g, function (ch) { return ch.toUpperCase(); });
        }

        const words = username.split(/\s+/).filter(Boolean);
        const initials = words.length >= 2
            ? (words[0][0] + words[1][0]).toUpperCase()
            : username.slice(0, 2).toUpperCase();

        return {
            email: email,
            role: role,
            username: username || "Pengguna",
            initials: initials || "US"
        };
    }

    function renderNavbarAuth() {
        const session = getAuthSession();

        if (!session) {
            joinBtn.classList.remove("hidden");
            userProfile.classList.add("hidden");
            return;
        }

        joinBtn.classList.add("hidden");
        userProfile.classList.remove("hidden");

        const roleLabel = session.role === "staff" ? "Administrator" : "Customer";

        const initialsEl = document.getElementById("navUserInitials");
        const emailEl = document.getElementById("navUserEmail");
        const roleEl = document.getElementById("navUserRole");
        const dropNameEl = document.getElementById("navDropdownName");
        const dropEmailEl = document.getElementById("navDropdownEmail");

        if (initialsEl) initialsEl.textContent = session.initials;
        if (emailEl) emailEl.textContent = session.email;
        if (roleEl) roleEl.textContent = roleLabel;
        if (dropNameEl) dropNameEl.textContent = session.username;
        if (dropEmailEl) dropEmailEl.textContent = session.email;

        if (adminPanelLink) {
            if (session.role === "staff") {
                adminPanelLink.classList.remove("hidden");
                adminPanelLink.classList.add("flex");
            } else {
                adminPanelLink.classList.add("hidden");
                adminPanelLink.classList.remove("flex");
            }
        }
    }

    if (profileToggle && profileDropdown) {
        profileToggle.addEventListener("click", function (event) {
            event.stopPropagation();
            profileDropdown.classList.toggle("hidden");
        });

        document.addEventListener("click", function (event) {
            if (!userProfile.contains(event.target)) {
                profileDropdown.classList.add("hidden");
            }
        });
    }

    if (logoutBtn) {
        logoutBtn.addEventListener("click", function () {
            sessionStorage.removeItem("UrbanRole");
            sessionStorage.removeItem("UrbanEmail");
            sessionStorage.removeItem("UrbanUsername");
            localStorage.removeItem("UrbanRole");
            localStorage.removeItem("UrbanEmail");
            localStorage.removeItem("UrbanUsername");
            if (profileDropdown) profileDropdown.classList.add("hidden");
            renderNavbarAuth();
            window.location.href = "/";
        });
    }

    renderNavbarAuth();
})();

