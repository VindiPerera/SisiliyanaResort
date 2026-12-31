import { createInertiaApp } from '@inertiajs/react';

createInertiaApp({
    title: (title) => (title ? `${title} | Sisiliyana Stone Resort` : 'Sisiliyana Stone Resort'),
    pages: './Pages',
    defaults: {
        visitOptions: (_href, options) => ({
            ...options,
            viewTransition: !window.matchMedia('(prefers-reduced-motion: reduce)').matches,
        }),
    },
    progress: { color: '#d4af37' },
});
