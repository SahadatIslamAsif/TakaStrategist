document.addEventListener('DOMContentLoaded', function () {
    const sidebar         = document.getElementById('sidebar');
    const sidebarToggle   = document.getElementById('sidebarToggle');
    const sidebarBackdrop = document.getElementById('sidebarBackdrop');

    if (!sidebar || !sidebarToggle) return;

    function toggleSidebar() {
        sidebar.classList.toggle('active');
        if (sidebarBackdrop) sidebarBackdrop.classList.toggle('active');
    }

    function closeSidebar() {
        sidebar.classList.remove('active');
        if (sidebarBackdrop) sidebarBackdrop.classList.remove('active');
    }

    sidebarToggle.addEventListener('click', function (e) {
        e.stopPropagation();
        toggleSidebar();
    });

    if (sidebarBackdrop) {
        sidebarBackdrop.addEventListener('click', closeSidebar);
    }

    sidebar.querySelectorAll('.nav-link').forEach(link => {
        link.addEventListener('click', function () {
            if (window.innerWidth <= 768) closeSidebar();
        });
    });

    highlightActivePage();

    const brand = sidebar.querySelector('.sidebar-brand');
    if (brand) {
        brand.addEventListener('click', () => window.location.href = '/TakaStrategist/dashboard');
    }
});

function highlightActivePage() {
    const path = window.location.pathname;
    document.querySelectorAll('.nav-link').forEach(link => {
        const href = link.getAttribute('href');
        if (!href || href === '#') return;
        link.classList.toggle('active', path === href || path.startsWith(href + '/'));
    });
}
