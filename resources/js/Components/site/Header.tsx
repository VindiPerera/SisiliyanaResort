import { Link, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { ButtonLink } from '@/Components/ui/Button';
import { cn } from '@/lib/cn';
import { useResort } from '@/lib/useResort';

const links = [
    ['/rooms', 'Rooms'],
    ['/restaurant', 'Restaurant'],
    ['/day-out', 'Day-out'],
    ['/wedding-hall', 'Wedding hall'],
    ['/offers', 'Offers'],
    ['/gallery', 'Gallery'],
    ['/contact', 'Contact'],
] as const;

export function Header() {
    const resort = useResort();
    const { url } = usePage();
    const [open, setOpen] = useState(false);

    useEffect(() => setOpen(false), [url]);

    const items = links.map(([href, label]) => (
        <Link key={href} href={href} aria-current={url.startsWith(href) ? 'page' : undefined} className={cn('px-3 py-3 text-sm font-semibold', url.startsWith(href) && 'text-gold-light')}>
            {label}
        </Link>
    ));

    return (
        <header className="sticky top-0 z-30 border-b border-line bg-night/95 [view-transition-name:site-header]">
            <div className="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 lg:px-6">
                <Link href="/" className="flex items-center gap-3">
                    <img src="/images/logo.png" alt={`${resort.name} logo`} className="size-13 rounded-full object-cover lg:size-16" />
                    <span className="hidden font-display text-2xl font-bold sm:inline">
                        Sisiliyana <span className="text-gold">Stone Resort</span>
                    </span>
                </Link>
                <nav aria-label="Main" className="hidden flex-wrap xl:flex">{items}</nav>
                <div className="hidden md:block"><ButtonLink href={resort.tel} pulse>Call {resort.phone}</ButtonLink></div>
                <button type="button" aria-expanded={open} aria-controls="mobile-menu" onClick={() => setOpen(!open)} className="min-h-11 min-w-11 cursor-pointer font-extrabold text-gold-light xl:hidden">
                    Menu
                </button>
            </div>
            {open && <nav id="mobile-menu" aria-label="Main" className="flex flex-col border-t border-line px-4 py-2 xl:hidden">{items}</nav>}
        </header>
    );
}
