import { router } from '@inertiajs/react';
import { DataTable, Panel } from '@/Components/portal/Blocks';
import { Button } from '@/Components/ui/Button';
import PortalLayout from '@/Layouts/PortalLayout';

type Unit = { room_type_id: number; unit: number; name: string; dirty: boolean; state: string };

export default function Housekeeping({ rooms }: { rooms: Unit[] }) {
    // Rooms needing work come first.
    const sorted = [...rooms].sort((a, b) => Number(b.dirty) - Number(a.dirty));
    const mark = (r: Unit) => router.post('/admin/housekeeping', { room_type_id: r.room_type_id, unit: r.unit, dirty: !r.dirty }, { preserveScroll: true });

    return (
        <PortalLayout title="Housekeeping">
            <Panel title={`${rooms.filter((r) => r.dirty).length} to clean`}>
                <DataTable columns={['Room', 'Today', 'Cleaning', '']} rows={sorted.map((r) => [
                    r.name, r.state,
                    <b className={r.dirty ? 'text-[#7a1f10]' : 'text-[#23521a]'}>{r.dirty ? 'Needs cleaning' : 'Clean'}</b>,
                    <Button variant="portal" onClick={() => mark(r)}>{r.dirty ? 'Mark clean' : 'Needs cleaning'}</Button>,
                ])} />
            </Panel>
        </PortalLayout>
    );
}
