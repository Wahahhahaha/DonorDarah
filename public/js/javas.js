    const currentPath = window.location.pathname;

    document.querySelectorAll('.sidebar-link, .submenu-link').forEach(link => {
        if (link.getAttribute('href') === currentPath) {
            link.closest('.sidebar-item')?.classList.add('active');
            link.closest('.submenu-item')?.classList.add('active');
            link.closest('.has-sub')?.classList.add('active');
            link.closest('.submenu')?.classList.add('active');
        }
    });
