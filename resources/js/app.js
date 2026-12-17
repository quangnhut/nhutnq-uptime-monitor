const liveMonitors = document.querySelector('[data-live-monitors]');

// Load the WebSocket code only on the page that uses it.
if (liveMonitors) {
    import('./live-monitors').then(({ start }) => start(liveMonitors));
}
