import { Link, usePage } from '@inertiajs/react';
import { cn } from '@/lib/cn';

export const modules = [
    ['/admin', 'Dashboard'],
    ['/admin/calendar', 'Room calendar'],
    ['/admin/reservations', 'Reservations'],
    ['/admin/check-in', 'Check-in'],
    ['/admin/restaurant/tables', 'Restaurant'],
    ['/admin/day-outs/packages', 'Day-outs'],
    ['/admin/hall', 'Wedding hall'],
    ['/admin/guests', 'Guests'],
    ['/admin/housekeeping', 'Housekeeping'],
    ['/admin/billing', 'Billing'],
    ['/admin/reports', 'Reports'],
    ['/admin/content', 'Website'],
    ['/admin/settings/users', 'Settings'],
] as const;

/** `current` overrides URL matching, for previews. Role filtering arrives with staff login in Phase 3. */
export function Sidebar({ current }: { current?: string }) {
    const { url } = usePage();
    const path = current ?? url.split('?')[0];

    return (
        <aside className="flex flex-col gap-1 bg-night px-3.5 py-5 md:w-58 md:shrink-0">
            <div className="flex items-center gap-2.5 px-1.5 pb-4">
                <img src="/images/logo.png" alt="Sisiliyana logo" className="size-13 rounded-full object-cover" />
                <b className="font-display text-2xl text-gold-light">Sisiliyana</b>
            </div>
            <nav aria-label="Portal" className="flex flex-wrap gap-1 md:flex-col">
                {modules.map(([href, label]) => {
                    const active = href === '/admin' ? path === href : path.startsWith(href);

                    return (
                        <Link key={href} href={href} aria-current={active ? 'page' : undefined} className={cn('rounded-control px-3.5 py-3 text-sm font-semibold', active ? 'bg-gold text-ink' : 'text-[#e8dfc8] hover:bg-surface')}>
                            {label}
                        </Link>
                    );
                })}
            </nav>
        </aside>
    );
}
