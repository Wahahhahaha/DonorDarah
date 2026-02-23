    const currentPath = window.location.pathname;

    document.querySelectorAll('.sidebar-link, .submenu-link').forEach(link => {
        if (link.getAttribute('href') === currentPath) {
            link.closest('.sidebar-item')?.classList.add('active');
            link.closest('.submenu-item')?.classList.add('active');
            link.closest('.has-sub')?.classList.add('active');
            link.closest('.submenu')?.classList.add('active');
        }
    });

document.addEventListener("DOMContentLoaded", function () {
    const levelSelect = document.getElementById("levelSelect");
    const roleSelect = document.getElementById("roleSelect");

    levelSelect.addEventListener("change", function () {
        if (this.value == "2") {
            roleSelect.disabled = true;
            roleSelect.selectedIndex = 0;
        } else {
            roleSelect.disabled = false;
        }
    });
});
