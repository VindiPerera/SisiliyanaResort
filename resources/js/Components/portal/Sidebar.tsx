import { Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { cn } from '@/lib/cn';

type Staff = { name: string; prices: boolean; accounts: boolean } | null;

const modules = [
    ['/admin', 'Dashboard'],
    ['/admin/bookings', 'All bookings'],
    ['/admin/bookings?type=room', 'Rooms'],
    ['/admin/bookings?type=dayout', 'Day-outs'],
    ['/admin/bookings?type=wedding', 'Weddings'],
    ['/admin/bookings?type=table', 'Tables'],
    ['/admin/billing', 'Billing'],
    ['/admin/expenses', 'Expenses'],
    ['/admin/reports', 'Reports'],
    ['/admin/rooms', 'Manage rooms'],
    ['/admin/packages', 'Manage packages'],
    ['/admin/gallery', 'Manage gallery'],
] as const;

/** `current` overrides URL matching, for previews. */
export function Sidebar({ current }: { current?: string }) {
    const { url, props } = usePage<{ staff: Staff }>();
    const [open, setOpen] = useState(false);
    const path = current ?? url;
    const type = path.match(/[?&]type=(\w+)/)?.[1];

    return (
        <aside className="flex flex-col gap-1 bg-night px-3.5 py-3 md:w-58 md:shrink-0 md:py-5">
            <div className="flex items-center gap-2.5 px-1.5 md:pb-4">
                <img src="/images/logo.png" alt="Sisiliyana logo" className="size-13 rounded-full object-cover" />
                <b className="font-display text-2xl text-gold-light">Sisiliyana</b>
                <button type="button" aria-expanded={open} onClick={() => setOpen(!open)} className="ml-auto cursor-pointer px-2 py-3 font-extrabold text-gold-light md:hidden">{open ? 'Close' : 'Menu'}</button>
            </div>
            <nav aria-label="Portal" className={cn('flex-col gap-1 md:flex', open ? 'flex' : 'hidden')}>
                {modules.filter(([href]) => (!['/admin/rooms', '/admin/packages', '/admin/gallery'].includes(href) || props.staff?.prices !== false)
                    && (!['/admin/billing', '/admin/expenses', '/admin/reports'].includes(href) || props.staff?.accounts !== false)).map(([href, label]) => {
                    const [base, query] = href.split('?');
                    const active = base === '/admin' ? path === base : path.startsWith(base) && (base !== '/admin/bookings' || query?.split('=')[1] === type);

                    return (
                        <Link key={href} href={href} onClick={() => setOpen(false)} aria-current={active ? 'page' : undefined} className={cn('rounded-control px-3.5 py-3 text-sm font-semibold', active ? 'bg-gold text-ink' : 'text-[#e8dfc8] hover:bg-surface')}>
                            {label}
                        </Link>
                    );
                })}
            </nav>
            {props.staff && (
                <div className={cn('mt-4 border-t border-line px-3.5 pt-4 text-sm text-[#e8dfc8] md:block', !open && 'hidden')}>
                    {props.staff.name}
                    <button type="button" onClick={() => router.post('/admin/logout')} className="block cursor-pointer py-2 font-extrabold text-gold-light">Sign out</button>
                </div>
            )}
        </aside>
    );
}
