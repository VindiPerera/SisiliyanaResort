import { BookingTable } from '@/Components/portal/BookingTable';
import { Panel, StatCard } from '@/Components/portal/Blocks';
import { ButtonLink } from '@/Components/ui/Button';
import PortalLayout from '@/Layouts/PortalLayout';
import type { Row } from '@/lib/bookings';

export default function Dashboard({ stats, pending }: { stats: Record<string, number>; pending: Row[] }) {
    return (
        <PortalLayout title="Dashboard" action={<ButtonLink href="/admin/bookings/new" variant="portal">New booking</ButtonLink>}>
            <div className="grid grid-cols-[repeat(auto-fit,minmax(170px,1fr))] gap-3.5">
                {Object.entries(stats).map(([label, value]) => <StatCard key={label} label={label} value={value} />)}
            </div>
            <Panel title="Bookings waiting for confirmation"><BookingTable rows={pending} /></Panel>
        </PortalLayout>
    );
}
