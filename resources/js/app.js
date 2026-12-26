document.addEventListener('DOMContentLoaded', () => {
    const toggleBtn = document.querySelector('[data-mobile-menu-toggle]');
    const mobileMenu = document.querySelector('[data-mobile-menu]');

    if (toggleBtn && mobileMenu) {
        const openIcon = toggleBtn.querySelector('[data-icon-open]');
        const closeIcon = toggleBtn.querySelector('[data-icon-close]');

        toggleBtn.addEventListener('click', () => {
            const isHidden = mobileMenu.classList.toggle('hidden');
            toggleBtn.setAttribute('aria-expanded', String(!isHidden));
            if (openIcon && closeIcon) {
                openIcon.classList.toggle('hidden', !isHidden);
                closeIcon.classList.toggle('hidden', isHidden);
            }
        });
    }

    document.querySelectorAll('[data-dismiss-alert]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const alertBox = btn.closest('[role="alert"]');
            if (alertBox) {
                alertBox.remove();
            }
        });
    });
});
