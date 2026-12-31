import { Head, router } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { Sidebar } from '@/Components/portal/Sidebar';
import { Toast } from '@/Components/ui/Toast';

type Props = { title: string; action?: ReactNode; current?: string; user?: string; children: ReactNode };

export default function PortalLayout({ title, action, current, user, children }: Props) {
    return (
        <div className="flex min-h-screen flex-col bg-portal text-[#1c160a] md:flex-row">
            <Head title={title} />
            <Sidebar current={current} />
            <div className="min-w-0 flex-1">
                <header className="flex flex-wrap items-center justify-between gap-3 border-b border-portal-line bg-white px-4 py-3.5 md:px-7">
                    <form action="/admin/bookings" onSubmit={(e) => { e.preventDefault(); router.get("/admin/bookings", { search: new FormData(e.currentTarget).get("search") as string }); }}>
                        <input type="search" name="search" aria-label="Search" placeholder="Search name, mobile or reference" className="h-11 w-80 max-w-full rounded-control border border-field px-3.5" />
                    </form>
                    {user && <span className="text-[13px] font-extrabold">{user}</span>}
                </header>
                <main className="grid animate-rise grid-cols-[minmax(0,1fr)] content-start gap-5 p-4 md:p-7">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <h1 className="font-display text-4xl font-bold">{title}</h1>
                        {action}
                    </div>
                    {children}
                </main>
            </div>
            <Toast />
        </div>
    );
}
