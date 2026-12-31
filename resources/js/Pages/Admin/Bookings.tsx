import { Link, router } from '@inertiajs/react';
import { BookingTable } from '@/Components/portal/BookingTable';
import { Panel } from '@/Components/portal/Blocks';
import { ButtonLink } from '@/Components/ui/Button';
import { Input, Select } from '@/Components/ui/Field';
import PortalLayout from '@/Layouts/PortalLayout';
import { typeLabels } from '@/lib/bookings';
import type { Row } from '@/lib/bookings';

type Props = {
    bookings: { data: Row[]; total: number; prev_page_url: string | null; next_page_url: string | null };
    filters: { type?: string; status?: string; from?: string; search?: string };
    types: string[];
};

export default function Bookings({ bookings, filters, types }: Props) {
    const apply = (change: Props['filters']) =>
        router.get('/admin/bookings', Object.fromEntries(Object.entries({ ...filters, ...change }).filter(([, v]) => v)) as Record<string, string>, { preserveState: true });

    return (
        <PortalLayout title={filters.type ? `${typeLabels[filters.type]} bookings` : 'All bookings'} action={<ButtonLink href="/admin/bookings/new" variant="portal">New booking</ButtonLink>}>
            <div className="grid max-w-3xl gap-3 sm:grid-cols-3">
                <Select label="Type" value={filters.type ?? ''} onChange={(e) => apply({ type: e.target.value })}>
                    <option value="">All</option>
                    {types.map((t) => <option key={t} value={t}>{typeLabels[t]}</option>)}
                </Select>
                <Select label="Status" value={filters.status ?? ''} onChange={(e) => apply({ status: e.target.value })}>
                    <option value="">All</option>
                    {['pending', 'confirmed', 'checked_in', 'checked_out', 'cancelled', 'no_show'].map((s) => <option key={s} value={s}>{s.replace('_', ' ')}</option>)}
                </Select>
                <Input label="Date from" type="date" value={filters.from ?? ''} onChange={(e) => apply({ from: e.target.value })} />
            </div>
            <Panel title={`${bookings.total} found`}>
                <BookingTable rows={bookings.data} />
                <div className="mt-3 flex gap-4 font-extrabold text-gold-ink">
                    {bookings.prev_page_url && <Link href={bookings.prev_page_url}>← Newer</Link>}
                    {bookings.next_page_url && <Link href={bookings.next_page_url}>Older →</Link>}
                </div>
            </Panel>
        </PortalLayout>
    );
}
