/* ==========================================================
   SANTRISEHAT
   Author : M. Saiful Bahri
   ========================================================== */

document.addEventListener("DOMContentLoaded", function () {

    /* ======================================================
       AUTO RELOCATE ALL BOOTSTRAP MODALS OUTSIDE .WRAPPER
       Modals must be direct children of <body> so aria-hidden on .wrapper
       does not conflict with focused elements inside modals.
    ====================================================== */
    document.querySelectorAll(".modal").forEach(function (modal) {
        if (modal.closest(".wrapper")) {
            document.body.appendChild(modal);
        }
    });

    function updateClock() {

        const clock = document.getElementById("clock");

        if (!clock) return;

        const now = new Date();

        clock.innerHTML = now.toLocaleTimeString("id-ID", {
            hour: "2-digit",
            minute: "2-digit",
            second: "2-digit"
        });

    }

    updateClock();

    setInterval(updateClock, 1000);



    /* ======================================================
       SIDEBAR TOGGLE & RESPONSIVE DRAWER
    ====================================================== */

    const sidebar  = document.querySelector(".sidebar");
    const toggle   = document.getElementById("sidebarToggle");
    const closeBtn = document.getElementById("sidebarCloseBtn");
    const overlay  = document.getElementById("sidebarOverlay");

    function openSidebarMobile() {
        if (sidebar) sidebar.classList.add("show");
        if (overlay) overlay.classList.add("show");
    }

    function closeSidebarMobile() {
        if (sidebar) sidebar.classList.remove("show");
        if (overlay) overlay.classList.remove("show");
    }

    if (toggle && sidebar) {
        toggle.addEventListener("click", function (e) {
            e.preventDefault();

            // Desktop
            if (window.innerWidth >= 992) {
                document.body.classList.toggle("sidebar-collapse");
                localStorage.setItem(
                    "sidebar-collapse",
                    document.body.classList.contains("sidebar-collapse")
                );
            }
            // Mobile
            else {
                if (sidebar.classList.contains("show")) {
                    closeSidebarMobile();
                } else {
                    openSidebarMobile();
                }
            }
        });
    }

    if (closeBtn) closeBtn.addEventListener("click", closeSidebarMobile);
    if (overlay)  overlay.addEventListener("click", closeSidebarMobile);

    /* ======================================================
       RESTORE SIDEBAR DESKTOP STATE
    ====================================================== */

    if (localStorage.getItem("sidebar-collapse") === "true") {
        document.body.classList.add("sidebar-collapse");
    }

    /* ======================================================
       AUTO CLOSE SIDEBAR MOBILE ON MENU CLICK
    ====================================================== */

    document.querySelectorAll(".sidebar .nav-link").forEach(function (item) {
        item.addEventListener("click", function () {
            if (window.innerWidth < 992) {
                closeSidebarMobile();
            }
        });
    });



    /* ======================================================
       NAVBAR SHADOW
    ====================================================== */

    const navbar = document.querySelector(".navbar");

    window.addEventListener("scroll", function () {

        if (!navbar) return;

        if (window.scrollY > 10) {

            navbar.classList.add("scrolled");

        } else {

            navbar.classList.remove("scrolled");

        }

    });



    /* ======================================================
       CARD ANIMATION
    ====================================================== */

    document.querySelectorAll(".card").forEach(function (card) {

        card.classList.add("fade-up");

    });



    /* ======================================================
       BOOTSTRAP TOOLTIP
    ====================================================== */

    const tooltipTriggerList = [].slice.call(
        document.querySelectorAll('[data-bs-toggle="tooltip"]')
    );

    tooltipTriggerList.map(function (tooltipTriggerEl) {

        return new bootstrap.Tooltip(tooltipTriggerEl);

    });



    /* ======================================================
       WINDOW RESIZE
    ====================================================== */

    window.addEventListener("resize", function () {

        if (window.innerWidth > 992) {

            sidebar.classList.remove("show");

        }

    });

    /* ======================================================
       DATATABLES DEFAULT INDONESIAN LANGUAGE
    ====================================================== */
    if (window.jQuery && $.fn && $.fn.DataTable) {
        $.extend(true, $.fn.DataTable.defaults, {
            language: {
                emptyTable: "Tidak ada data yang tersedia pada tabel ini",
                info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
                infoEmpty: "Menampilkan 0 sampai 0 dari 0 data",
                infoFiltered: "(disaring dari _MAX_ total data)",
                lengthMenu: "Tampilkan _MENU_ data",
                loadingRecords: "Memuat...",
                processing: "Sedang memproses...",
                search: "Cari:",
                zeroRecords: "Tidak ditemukan data yang sesuai",
                paginate: {
                    first: "Pertama",
                    last: "Terakhir",
                    next: "Berikutnya",
                    previous: "Sebelumnya"
                }
            }
        });
    }
    /* ======================================================
       WAI-ARIA ARIA-HIDDEN ACCESSIBILITY FIX
       Mencegah warning 'Blocked aria-hidden on an element...' saat modal aktif
    ====================================================== */
    const wrapper = document.querySelector(".wrapper");
    if (wrapper) {
        const removeWrapperAriaHidden = function () {
            if (wrapper.hasAttribute("aria-hidden")) {
                wrapper.removeAttribute("aria-hidden");
            }
        };

        removeWrapperAriaHidden();

        const observer = new MutationObserver(function (mutations) {
            mutations.forEach(function (mutation) {
                if (mutation.type === "attributes" && mutation.attributeName === "aria-hidden") {
                    removeWrapperAriaHidden();
                }
            });
        });

        observer.observe(wrapper, { attributes: true, attributeFilter: ["aria-hidden"] });
        
        document.addEventListener("focusin", removeWrapperAriaHidden);
        document.addEventListener("show.bs.modal", removeWrapperAriaHidden);
        document.addEventListener("shown.bs.modal", removeWrapperAriaHidden);
    }

});
