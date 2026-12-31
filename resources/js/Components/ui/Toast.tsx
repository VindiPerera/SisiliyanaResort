import { usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';

/** Short success message, top right. Set with ->with('success', '...') in Laravel. */
export function Toast({ message }: { message?: string }) {
    const flash = usePage<{ flash?: { success?: string } }>().props.flash;
    const text = message ?? flash?.success;
    const [visible, setVisible] = useState(false);

    useEffect(() => {
        setVisible(Boolean(text));
        const timer = setTimeout(() => setVisible(false), 4000);

        return () => clearTimeout(timer);
    }, [text, flash]);

    return (
        <div role="status" aria-live="polite" className="fixed top-4 right-4 z-50">
            {visible && <div className="animate-rise rounded-control border border-gold bg-ink px-5 py-3 font-extrabold text-gold-light shadow-2xl">{text}</div>}
        </div>
    );
}
