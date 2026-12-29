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

    // Pengiriman Pengingat WhatsApp via fetch agar log tersimpan dulu sebelum membuka tab WA & reload
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    const showWaFeedback = (message, tone = 'error', linkUrl = null) => {
        let container = document.querySelector('[data-wa-feedback]');
        if (!container) {
            container = document.createElement('div');
            container.setAttribute('data-wa-feedback', '');
            container.setAttribute('role', 'alert');
            const mainInner = document.querySelector('main > div');
            if (mainInner) {
                mainInner.prepend(container);
            }
        }

        const isSuccess = tone === 'success';
        container.className = isSuccess
            ? 'rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 flex flex-wrap items-center justify-between gap-2'
            : 'rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 flex flex-wrap items-center justify-between gap-2';

        container.innerHTML = '';
        const textSpan = document.createElement('span');
        textSpan.textContent = message;
        container.appendChild(textSpan);

        if (linkUrl) {
            const link = document.createElement('a');
            link.href = linkUrl;
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
            link.className = 'font-semibold underline underline-offset-4 hover:opacity-80';
            link.textContent = 'Buka WhatsApp sekarang';
            container.appendChild(link);
        }
    };

    document.querySelectorAll('form[data-wa-reminder-form]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();

            const submitBtn = form.querySelector('button[type="submit"]');
            const originalText = submitBtn ? submitBtn.textContent : '';
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Mencatat...';
            }

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {}),
                    },
                    body: new FormData(form),
                });

                const data = await response.json().catch(() => ({}));

                if (!response.ok || !data.ok || !data.wa_url) {
                    showWaFeedback(data.message || 'Gagal mencatat pengingat WhatsApp. Silakan coba lagi.', 'error');
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.textContent = originalText;
                    }
                    return;
                }

                const popup = window.open(data.wa_url, '_blank');
                if (popup) {
                    popup.opener = null;
                    window.location.reload();
                } else {
                    showWaFeedback(
                        'Log pengingat sudah tercatat, tetapi browser memblokir tab baru.',
                        'success',
                        data.wa_url
                    );
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.textContent = 'Kirim Ulang WA';
                    }
                }
            } catch {
                showWaFeedback('Terjadi gangguan koneksi saat mencatat pengingat WhatsApp.', 'error');
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = originalText;
                }
            }
        });
    });

    // Modal konfirmasi pembatalan pembayaran
    const batalModal = document.querySelector('[data-batal-modal]');
    if (batalModal) {
        const batalForm = batalModal.querySelector('[data-batal-form]');
        const batalInfo = batalModal.querySelector('[data-batal-info]');
        const batalReason = batalModal.querySelector('[data-batal-reason]');

        const closeModal = () => {
            batalModal.classList.add('hidden');
            batalModal.setAttribute('aria-hidden', 'true');
            if (batalReason) {
                batalReason.value = '';
            }
        };

        document.querySelectorAll('[data-open-batal-modal]').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (batalForm) {
                    batalForm.action = btn.dataset.action || '';
                }
                if (batalInfo) {
                    batalInfo.textContent = btn.dataset.info || '';
                }
                batalModal.classList.remove('hidden');
                batalModal.setAttribute('aria-hidden', 'false');
                if (batalReason) {
                    batalReason.focus();
                }
            });
        });

        batalModal.querySelectorAll('[data-close-batal-modal]').forEach((btn) => {
            btn.addEventListener('click', closeModal);
        });

        batalModal.addEventListener('click', (event) => {
            if (event.target === batalModal) {
                closeModal();
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !batalModal.classList.contains('hidden')) {
                closeModal();
            }
        });
    }
});
