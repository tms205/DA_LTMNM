const bell = document.querySelector('[data-unread-url]');

if (bell) {
    const badge = bell.querySelector('.notification-count');
    let requestInFlight = false;

    async function updateBadge() {
        if (document.hidden || requestInFlight) {
            return;
        }

        requestInFlight = true;

        try {
            const response = await fetch(bell.dataset.unreadUrl, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
            });

            if (response.redirected || response.status === 401 || response.status === 419) {
                window.location.assign(bell.dataset.loginUrl);
                return;
            }

            if (response.ok) {
                const { count } = await response.json();
                badge.hidden = count < 1;
                badge.textContent = count > 99 ? '99+' : count;
                bell.setAttribute('aria-label', count ? 'Thông báo (' + count + ' chưa đọc)' : 'Thông báo');
            }
        } catch {
            // The inbox link remains available if the count cannot be refreshed.
        } finally {
            requestInFlight = false;
        }
    }

    void updateBadge();
    window.setInterval(updateBadge, 20000);
    document.addEventListener('visibilitychange', updateBadge);
}
