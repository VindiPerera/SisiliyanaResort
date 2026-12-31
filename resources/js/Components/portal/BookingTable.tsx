import { Link } from '@inertiajs/react';
import { DataTable } from '@/Components/portal/Blocks';
import { StateBlock } from '@/Components/ui/States';
import { StatusBadge } from '@/Components/ui/StatusBadge';
import type { Status } from '@/Components/ui/StatusBadge';
import { money, typeLabels } from '@/lib/bookings';
import type { Row } from '@/lib/bookings';

export function BookingTable({ rows }: { rows: Row[] }) {
    return (
        <DataTable
            columns={['Reference', 'Guest', 'Mobile', 'Type', 'Date', 'Guests', 'Total', 'Status']}
            empty={<StateBlock kind="empty" />}
            rows={rows.map((b) => [
                <Link href={`/admin/bookings/${b.id}`} className="font-extrabold text-gold-ink underline">{b.reference}</Link>,
                b.name,
                <a href={`tel:${b.phone}`}>{b.phone}</a>,
                [typeLabels[b.type], b.item].filter(Boolean).join(' · '),
                [b.date, b.end_date && `→ ${b.end_date}`, b.time].filter(Boolean).join(' '),
                b.guests,
                money(b.total),
                <StatusBadge status={b.status as Status} />,
            ])}
        />
    );
}
