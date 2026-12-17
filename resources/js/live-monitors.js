import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

const REFRESH_DELAY = 300;

export function start(container) {
    const indicator = container.querySelector('[data-live-indicator]');
    const reverb = JSON.parse(container.dataset.reverb);
    let refreshTimer;

    const echo = new Echo({
        broadcaster: 'reverb',
        Pusher,
        key: reverb.key,
        wsHost: reverb.host,
        wsPort: reverb.port ?? 80,
        wssPort: reverb.port ?? 443,
        forceTLS: reverb.tls,
        enabledTransports: ['ws', 'wss'],
    });

    // Several monitors often change together, so wait a moment and refresh once.
    const scheduleRefresh = () => {
        clearTimeout(refreshTimer);
        refreshTimer = setTimeout(() => refreshStatuses(container), REFRESH_DELAY);
    };

    echo.private(`teams.${container.dataset.teamId}`)
        // Runs after every (re)connection, to catch changes missed while offline.
        .subscribed(() => {
            indicator.textContent = 'Live';
            scheduleRefresh();
        })
        .listen('MonitorStatusChanged', scheduleRefresh);

    echo.connector.pusher.connection.bind('state_change', ({ current }) => {
        if (current !== 'connected') {
            indicator.textContent = 'Reconnecting...';
        }
    });
}

/**
 * Fetch this page again and replace only the status badges. The server stays the
 * only place that draws them, and the keyboard focus and scroll position are kept.
 */
async function refreshStatuses(container) {
    const response = await fetch(window.location.href).catch(() => null);

    if (!response?.ok || response.redirected) {
        return;
    }

    const page = new DOMParser().parseFromString(await response.text(), 'text/html');

    container.querySelectorAll('[data-monitor-status]').forEach((badge) => {
        const updated = page.querySelector(`[data-monitor-status="${badge.dataset.monitorStatus}"]`);

        if (updated && updated.outerHTML !== badge.outerHTML) {
            badge.replaceWith(updated);
        }
    });
}
