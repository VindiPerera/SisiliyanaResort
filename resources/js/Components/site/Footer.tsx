import { Link } from '@inertiajs/react';
import { useResort } from '@/lib/useResort';

export function Footer() {
    const resort = useResort();

    return (
        <footer className="border-t border-line px-6 py-10 text-center text-sm leading-9 text-[#b9ad8e]">
            <div className="font-display text-3xl font-bold text-gold">{resort.name}</div>
            <nav aria-label="Footer" className="flex flex-wrap justify-center gap-x-4 text-gold-light">
                <Link href="/about">About</Link>
                <Link href="/faq">FAQ and policies</Link>
                <Link href="/account/manage">Manage booking</Link>
                <Link href="/admin/login">Staff login</Link>
            </nav>
            <p>{resort.tagline}</p>
        </footer>
    );
}
