(function () {
    const config = window.ADMIN_DASHBOARD_CONFIG || {};
    const spacesBaseUrl = (config.routes && config.routes.spacesBase) || "/admin/spaces";
    const setAllAvailableUrl = (config.routes && config.routes.setAllAvailable) || "/admin/spaces/set-all-available";

    let spacesList = Array.isArray(config.spaces) ? config.spaces.map(normalizeSpace) : [];
    let toastTimer;

    function normalizeSpace(raw) {
        return {
            id: Number(raw.id),
            unit_id: String(raw.unit_id ?? ""),
            code: String(raw.code ?? ""),
            name: String(raw.name ?? ""),
            category: String(raw.category ?? "Individual Desk"),
            floor: String(raw.floor ?? ""),
            price: Number(raw.price ?? 0),
            status: String(raw.status ?? "available"),
            facilities: raw.facilities ? String(raw.facilities) : ""
        };
    }

    function getCsrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        if (meta && meta.getAttribute("content")) {
            return meta.getAttribute("content");
        }
        const tokenInput = document.querySelector('#spaceForm input[name="_token"]');
        return tokenInput ? tokenInput.value : "";
    }

    function escapeHtml(value) {
        return String(value ?? "").replace(/[&<>"']/g, function (ch) {
            return {
                "&": "&amp;",
                "<": "&lt;",
                ">": "&gt;",
                '"': "&quot;",
                "'": "&#39;"
            }[ch];
        });
    }

    function formatRupiah(num) {
        return "IDR " + Number(num || 0).toLocaleString("id-ID");
    }

    async function apiRequest(url, method, body) {
        const response = await fetch(url, {
            method: method,
            headers: {
                Accept: "application/json",
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": getCsrfToken(),
                "X-Requested-With": "XMLHttpRequest"
            },
            body: body ? JSON.stringify(body) : undefined
        });

        let payload = {};
        try {
            payload = await response.json();
        } catch (err) {
            payload = {};
        }

        if (!response.ok) {
            let errorMessage = payload.message || `Gagal memproses permintaan (HTTP ${response.status}).`;
            if (payload.errors && typeof payload.errors === "object") {
                const firstErrorList = Object.values(payload.errors)[0];
                if (Array.isArray(firstErrorList) && firstErrorList[0]) {
                    errorMessage = firstErrorList[0];
                }
            }
            throw new Error(errorMessage);
        }

        return payload;
    }

    // Render Metrik Kartu Atas, Breakdown Kategori, dan Tabel Inventaris
    function renderDashboard() {
        const searchVal = document.getElementById("searchInput").value.trim().toLowerCase();
        const floorFilter = document.getElementById("filterFloor").value;
        const catFilter = document.getElementById("filterCategory").value;
        const statusFilter = document.getElementById("filterStatus").value;

        // 1. Hitung Statistik Keseluruhan dari data DB terkini
        const totalUnits = spacesList.length;
        let availCount = 0;
        let occCount = 0;
        let maintCount = 0;
        let maxRevenue = 0;

        spacesList.forEach(function (item) {
            maxRevenue += Number(item.price || 0);
            if (item.status === "available") availCount++;
            else if (item.status === "occupied") occCount++;
            else if (item.status === "maintenance") maintCount++;
        });

        const availPct = totalUnits ? Math.round((availCount / totalUnits) * 100) : 0;
        const occPct = totalUnits ? Math.round((occCount / totalUnits) * 100) : 0;
        const maintPct = totalUnits ? Math.round((maintCount / totalUnits) * 100) : 0;

        const categories = ["Individual Desk", "Meeting Room"];

        document.getElementById("sidebarTotalBadge").textContent = totalUnits;
        document.getElementById("metricTotalUnits").textContent = totalUnits + " Unit";
        const totalCatEl = document.getElementById("metricTotalCategories");
        if (totalCatEl) totalCatEl.textContent = categories.length + " Kategori";

        document.getElementById("metricAvailableUnits").textContent = availCount + " Unit";
        document.getElementById("metricAvailablePct").textContent = availPct + "%";

        document.getElementById("metricOccupiedUnits").textContent = occCount + " Unit";
        document.getElementById("metricOccupiedPct").textContent = occPct + "%";

        document.getElementById("metricMaintenanceUnits").textContent = maintCount + " Unit";
        document.getElementById("metricMaintenancePct").textContent = maintPct + "%";

        document.getElementById("metricMaxRevenuePerHour").textContent = formatRupiah(maxRevenue) + " / jam";
        document.getElementById("bubbleAvailPct").textContent = availPct + "%";
        document.getElementById("bubbleOccPct").textContent = occPct + "%";
        document.getElementById("bubbleMaintPct").textContent = maintPct + "%";

        // 2. Render Breakdown per Kategori
        const breakdownContainer = document.getElementById("categoryBreakdownList");
        breakdownContainer.innerHTML = "";

        categories.forEach(function (catName) {
            const catItems = spacesList.filter(function (s) { return s.category === catName; });
            const catAvail = catItems.filter(function (s) { return s.status === "available"; }).length;
            const pct = catItems.length ? Math.round((catAvail / catItems.length) * 100) : 0;

            breakdownContainer.innerHTML += `
                <div>
                    <div class="mb-1.5 flex items-center justify-between text-xs">
                        <span class="font-bold text-slate-800">${escapeHtml(catName)}</span>
                        <span class="text-slate-500">
                            <strong>${catAvail}</strong>/${catItems.length} Unit Tersedia
                        </span>
                    </div>
                    <div class="h-2.5 w-full overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full bg-red-600 transition-all duration-300" style="width: ${pct}%;"></div>
                    </div>
                </div>
            `;
        });

        // 3. Render Tabel Inventaris
        const tbody = document.getElementById("crudTableBody");
        const emptyState = document.getElementById("emptyTableState");
        tbody.innerHTML = "";

        let visibleRows = 0;

        spacesList.forEach(function (item) {
            const matchSearch =
                !searchVal ||
                item.code.toLowerCase().includes(searchVal) ||
                item.unit_id.toLowerCase().includes(searchVal) ||
                item.name.toLowerCase().includes(searchVal) ||
                item.floor.toLowerCase().includes(searchVal) ||
                item.facilities.toLowerCase().includes(searchVal);

            const matchFloor = floorFilter === "all" || item.floor === floorFilter;
            const matchCat = catFilter === "all" || item.category === catFilter;
            const matchStatus = statusFilter === "all" || item.status === statusFilter;

            if (!matchSearch || !matchFloor || !matchCat || !matchStatus) return;

            visibleRows++;

            let statusSelectClass = "bg-emerald-50 text-emerald-700 border-emerald-200";
            if (item.status === "occupied") {
                statusSelectClass = "bg-red-50 text-red-700 border-red-200";
            } else if (item.status === "maintenance") {
                statusSelectClass = "bg-amber-50 text-amber-700 border-amber-200";
            }

            const tr = document.createElement("tr");
            tr.className = "transition hover:bg-slate-50/80";

            const facilitiesText = item.facilities || "Standar Urban Space";

            tr.innerHTML = `
                <td class="py-3.5 pl-6 pr-3 font-bold text-slate-900 whitespace-nowrap">
                    <span class="rounded bg-slate-100 px-2.5 py-1 text-xs font-extrabold text-slate-800">#${escapeHtml(item.code)}</span>
                </td>

                <td class="px-3 py-3.5">
                    <div class="font-bold text-slate-900">${escapeHtml(item.name)}</div>
                    <div class="mt-0.5 text-[11px] font-medium text-red-600">${escapeHtml(item.category)} • <span class="font-normal text-slate-400">${escapeHtml(facilitiesText)}</span></div>
                </td>

                <td class="px-3 py-3.5 whitespace-nowrap text-slate-600">
                    <i class="fa-solid fa-location-dot mr-1 text-slate-400"></i>${escapeHtml(item.floor)}
                </td>

                <td class="px-3 py-3.5 whitespace-nowrap">
                    <select
                        onchange="quickChangeStatus(${item.id}, this.value, this)"
                        class="cursor-pointer rounded-full border px-3 py-1 text-[11px] font-bold outline-none disabled:cursor-wait disabled:opacity-60 ${statusSelectClass}"
                    >
                        <option value="available" ${item.status === "available" ? "selected" : ""}>● Tersedia (Live)</option>
                        <option value="occupied" ${item.status === "occupied" ? "selected" : ""}>● Terisi (Occupied)</option>
                        <option value="maintenance" ${item.status === "maintenance" ? "selected" : ""}>● Maintenance (Disable)</option>
                    </select>
                </td>

                <td class="px-3 py-3.5 font-bold text-slate-800 whitespace-nowrap">
                    ${formatRupiah(item.price)}
                </td>

                <td class="py-3.5 pl-3 pr-6 text-right whitespace-nowrap">
                    <button
                        type="button"
                        onclick="openEditModal(${item.id})"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition hover:border-slate-900 hover:bg-slate-900 hover:text-white"
                        title="Edit Data Ruangan"
                    >
                        <i class="fa-regular fa-pen-to-square"></i>
                    </button>
                </td>
            `;

            tbody.appendChild(tr);
        });

        const countLabel = document.getElementById("inventoryCountLabel");
        if (countLabel) {
            countLabel.textContent = "Menampilkan " + visibleRows + " dari " + totalUnits + " unit";
        }

        if (visibleRows === 0) {
            emptyState.classList.remove("hidden");
        } else {
            emptyState.classList.add("hidden");
        }
    }

    // Ubah Status Ketersediaan Langsung dari Tabel -> PATCH /admin/spaces/{space}/status
    window.quickChangeStatus = async function (spaceId, newStatus, selectEl) {
        const idx = spacesList.findIndex(function (s) { return s.id === Number(spaceId); });
        if (idx === -1) return;

        const prevStatus = spacesList[idx].status;
        if (selectEl) selectEl.disabled = true;

        try {
            const payload = await apiRequest(
                `${spacesBaseUrl}/${spaceId}/status`,
                "PATCH",
                { status: newStatus }
            );

            if (payload.data) {
                spacesList[idx] = normalizeSpace(payload.data);
            } else {
                spacesList[idx].status = newStatus;
            }

            renderDashboard();
            showToast(payload.message || `Status unit ${spacesList[idx].code} berhasil diperbarui.`);
        } catch (error) {
            if (selectEl) {
                selectEl.value = prevStatus;
                selectEl.disabled = false;
            }
            showToast(error.message || "Gagal memperbarui status unit.");
        }
    };

    // Buka Modal Edit Data Unit
    window.openEditModal = function (spaceId) {
        const item = spacesList.find(function (s) { return s.id === Number(spaceId); });
        if (!item) return;

        document.getElementById("editSpaceId").value = item.id;
        document.getElementById("modalSubtitle").textContent = "EDIT INVENTARIS #" + item.code;
        document.getElementById("modalTitle").textContent = "Edit Data Meja & Ruangan";

        document.getElementById("inputCode").value = item.code;
        document.getElementById("inputCategory").value = item.category;
        document.getElementById("inputName").value = item.name;
        document.getElementById("inputFloor").value = item.floor;
        document.getElementById("inputPrice").value = item.price;
        document.getElementById("inputStatus").value = item.status;
        document.getElementById("inputFacilities").value = item.facilities;

        const modal = document.getElementById("crudModal");
        modal.classList.remove("hidden");
        modal.classList.add("flex");
    };

    function closeCrudModal() {
        const modal = document.getElementById("crudModal");
        modal.classList.add("hidden");
        modal.classList.remove("flex");
    }

    document.getElementById("closeModalBtn").addEventListener("click", closeCrudModal);
    document.getElementById("cancelModalBtn").addEventListener("click", closeCrudModal);

    // Simpan Perubahan Edit Unit -> PUT /admin/spaces/{space}
    document.getElementById("spaceForm").addEventListener("submit", async function (e) {
        e.preventDefault();

        const spaceId = Number(document.getElementById("editSpaceId").value);
        const idx = spacesList.findIndex(function (s) { return s.id === spaceId; });
        if (idx === -1) return;

        const saveBtn = document.getElementById("saveEditBtn");
        const originalBtnHtml = saveBtn ? saveBtn.innerHTML : "";
        if (saveBtn) {
            saveBtn.disabled = true;
            saveBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1.5"></i> Menyimpan...';
        }

        const body = {
            name: document.getElementById("inputName").value.trim(),
            price: parseInt(document.getElementById("inputPrice").value, 10) || 0,
            status: document.getElementById("inputStatus").value,
            facilities: document.getElementById("inputFacilities").value.trim() || null
        };

        try {
            const payload = await apiRequest(`${spacesBaseUrl}/${spaceId}`, "PUT", body);

            if (payload.data) {
                spacesList[idx] = normalizeSpace(payload.data);
            } else {
                spacesList[idx] = { ...spacesList[idx], ...body, facilities: body.facilities || "" };
            }

            closeCrudModal();
            renderDashboard();
            showToast(payload.message || `Data #${spacesList[idx].code} berhasil diperbarui.`);
        } catch (error) {
            showToast(error.message || "Gagal menyimpan perubahan unit.");
        } finally {
            if (saveBtn) {
                saveBtn.disabled = false;
                saveBtn.innerHTML = originalBtnHtml;
            }
        }
    });

    // Set Semua Unit Tersedia -> POST /admin/spaces/set-all-available
    window.setAllAvailable = async function () {
        const btn = document.getElementById("btnSetAllAvailable");
        const originalHtml = btn ? btn.innerHTML : "";
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1.5"></i> Memproses...';
        }

        try {
            const payload = await apiRequest(setAllAvailableUrl, "POST");
            spacesList.forEach(function (item) {
                item.status = "available";
            });
            renderDashboard();
            showToast(payload.message || "Seluruh unit berhasil diatur menjadi Tersedia.");
        } catch (error) {
            showToast(error.message || "Gagal mengubah status semua unit.");
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = originalHtml;
            }
        }
    };

    window.setCategoryFilter = function (cat) {
        document.getElementById("filterCategory").value = cat;
        renderDashboard();
    };

    // Filter & Search Event Listeners
    document.getElementById("searchInput").addEventListener("input", renderDashboard);
    document.getElementById("filterFloor").addEventListener("change", renderDashboard);
    document.getElementById("filterCategory").addEventListener("change", renderDashboard);
    document.getElementById("filterStatus").addEventListener("change", renderDashboard);

    // Sidebar Mobile Toggle
    const sidebar = document.getElementById("sidebar");
    const openSidebarBtn = document.getElementById("openSidebarBtn");
    const closeSidebarBtn = document.getElementById("closeSidebarBtn");
    if (openSidebarBtn && sidebar) {
        openSidebarBtn.addEventListener("click", function () {
            sidebar.classList.remove("-translate-x-full");
        });
    }
    if (closeSidebarBtn && sidebar) {
        closeSidebarBtn.addEventListener("click", function () {
            sidebar.classList.add("-translate-x-full");
        });
    }

    // Toast Helper
    function showToast(msg) {
        clearTimeout(toastTimer);
        const toast = document.getElementById("toast");
        if (!toast) return;
        toast.textContent = msg;
        toast.classList.remove("hidden");
        toastTimer = setTimeout(function () {
            toast.classList.add("hidden");
        }, 3200);
    }

    // Jalankan saat halaman dimuat
    renderDashboard();
})();
