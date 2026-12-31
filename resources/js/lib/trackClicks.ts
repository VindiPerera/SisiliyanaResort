const services: [string, string][] = [['/rooms', 'rooms'], ['/restaurant', 'restaurant'], ['/day-out', 'day-out'], ['/wedding-hall', 'wedding']];

export function track(kind: 'call' | 'whatsapp') {
    const page = window.location.pathname;
    const token = document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1];

    // keepalive lets the request finish while the phone app opens. A failure is not the guest's problem.
    fetch('/contact-click', {
        method: 'POST',
        keepalive: true,
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', ...(token && { 'X-XSRF-TOKEN': decodeURIComponent(token) }) },
        body: JSON.stringify({ kind, page, service: services.find(([path]) => page.startsWith(path))?.[1] ?? 'general' }),
    }).catch(() => {});
}

export function trackContactLinks() {
    document.addEventListener('click', (event) => {
        const href = (event.target as Element).closest?.('a')?.getAttribute('href') ?? '';

        if (href.startsWith('tel:')) track('call');
        else if (href.startsWith('https://wa.me/')) track('whatsapp');
    });
}
