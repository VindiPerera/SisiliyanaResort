import { DataTable, Panel, StatCard } from '@/Components/portal/Blocks';
import { Button } from '@/Components/ui/Button';
import { StatusBadge } from '@/Components/ui/StatusBadge';
import PortalLayout from '@/Layouts/PortalLayout';

export default function Portal() {
    return (
        <PortalLayout title="Dashboard" current="/admin" user="Sample data" action={<Button variant="portal">New booking</Button>}>
            <div className="grid grid-cols-[repeat(auto-fit,minmax(170px,1fr))] gap-3.5">
                <StatCard label="Arrivals today" value={4} />
                <StatCard label="Departures" value={3} />
                <StatCard label="Occupancy" value="68%" />
            </div>
            <Panel title="Today's arrivals and stays">
                <DataTable
                    columns={['Booking', 'Guest', 'Room', 'Status']}
                    rows={[
                        ['SSR-1001', 'Guest A', 'Deluxe 101', <StatusBadge status="checked_in" />],
                        ['SSR-1002', 'Guest B', 'Family 201', <StatusBadge status="confirmed" />],
                    ]}
                />
            </Panel>
        </PortalLayout>
    );
}
