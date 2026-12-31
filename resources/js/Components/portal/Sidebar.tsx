import { Link, router, usePage } from '@inertiajs/react';
import { cn } from '@/lib/cn';

type Staff = { name: string; prices: boolean } | null;

const modules = [
    ['/admin', 'Dashboard'],
    ['/admin/bookings', 'All bookings'],
    ['/admin/bookings?type=room', 'Rooms'],
    ['/admin/bookings?type=dayout', 'Day-outs'],
    ['/admin/bookings?type=wedding', 'Weddings'],
    ['/admin/bookings?type=table', 'Tables'],
    ['/admin/rooms', 'Manage rooms'],
    ['/admin/packages', 'Manage packages'],
    ['/admin/gallery', 'Manage gallery'],
] as const;

/** `current` overrides URL matching, for previews. */
export function Sidebar({ current }: { current?: string }) {
    const { url, props } = usePage<{ staff: Staff }>();
    const path = current ?? url;
    const type = path.match(/[?&]type=(\w+)/)?.[1];

    return (
        <aside className="flex flex-col gap-1 bg-night px-3.5 py-5 md:w-58 md:shrink-0">
            <div className="flex items-center gap-2.5 px-1.5 pb-4">
                <img src="/images/logo.png" alt="Sisiliyana logo" className="size-13 rounded-full object-cover" />
                <b className="font-display text-2xl text-gold-light">Sisiliyana</b>
            </div>
            <nav aria-label="Portal" className="flex flex-wrap gap-1 md:flex-col">
                {modules.filter(([href]) => !['/admin/rooms', '/admin/packages', '/admin/gallery'].includes(href) || props.staff?.prices !== false).map(([href, label]) => {
                    const [base, query] = href.split('?');
                    const active = base === '/admin' ? path === base : path.startsWith(base) && (base !== '/admin/bookings' || query?.split('=')[1] === type);

                    return (
                        <Link key={href} href={href} aria-current={active ? 'page' : undefined} className={cn('rounded-control px-3.5 py-3 text-sm font-semibold', active ? 'bg-gold text-ink' : 'text-[#e8dfc8] hover:bg-surface')}>
                            {label}
                        </Link>
                    );
                })}
            </nav>
            {props.staff && (
                <div className="mt-4 border-t border-line px-3.5 pt-4 text-sm text-[#e8dfc8]">
                    {props.staff.name}
                    <button type="button" onClick={() => router.post('/admin/logout')} className="block cursor-pointer py-2 font-extrabold text-gold-light">Sign out</button>
                </div>
            )}
        </aside>
    );
}
