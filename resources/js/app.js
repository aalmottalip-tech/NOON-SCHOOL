const sidebar = document.getElementById('school-sidebar');
const sidebarToggle = document.getElementById('school-sidebar-toggle');
const sidebarBackdrop = document.getElementById('school-sidebar-backdrop');

if (sidebar && sidebarToggle && sidebarBackdrop) {
    const closeSidebar = () => {
        sidebar.classList.add('translate-x-full');
        sidebarBackdrop.classList.add('hidden');
        sidebarToggle.setAttribute('aria-expanded', 'false');
        sidebarToggle.setAttribute('aria-label', 'فتح القائمة');
    };

    sidebarToggle.addEventListener('click', () => {
        const isOpen = sidebar.classList.toggle('translate-x-full') === false;

        sidebarBackdrop.classList.toggle('hidden', !isOpen);
        sidebarToggle.setAttribute('aria-expanded', String(isOpen));
        sidebarToggle.setAttribute('aria-label', isOpen ? 'إغلاق القائمة' : 'فتح القائمة');
    });

    sidebarBackdrop.addEventListener('click', closeSidebar);
    sidebar.addEventListener('click', (event) => {
        if (event.target instanceof Element && event.target.closest('a')) {
            closeSidebar();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeSidebar();
        }
    });
}
