import { Link, router, usePage } from '@inertiajs/react';
import { DataTable, Panel } from '@/Components/portal/Blocks';
import { ButtonLink } from '@/Components/ui/Button';
import { FormError } from '@/Components/ui/FormError';
import PortalLayout from '@/Layouts/PortalLayout';
import { money } from '@/lib/bookings';
import { roomPhoto } from '@/lib/content';
import type { Room } from '@/lib/content';

export default function Rooms({ rooms }: { rooms: (Room & { quantity: number; is_published: boolean })[] }) {
    const { errors } = usePage().props;

    return (
        <PortalLayout title="Manage rooms" action={<ButtonLink href="/admin/rooms/create" variant="portal">Add room</ButtonLink>}>
            <FormError errors={errors as Record<string, string>} />
            <Panel>
                <DataTable columns={['Photo', 'Name', 'Price per night', 'Rooms', 'On website', '']} rows={rooms.map((r) => [
                    <img src={roomPhoto(r)} alt="" className="h-14 w-20 rounded-lg object-cover" />,
                    r.name,
                    r.price === null ? 'Not set' : money(r.price),
                    r.quantity,
                    r.is_published ? 'Yes' : 'Hidden',
                    <span className="flex gap-4 font-extrabold">
                        <Link href={`/admin/rooms/${r.id}/edit`} className="text-gold-ink underline">Edit</Link>
                        <button type="button" className="cursor-pointer text-[#7a1f10]" onClick={() => window.confirm(`Delete ${r.name}?`) && router.delete(`/admin/rooms/${r.id}`)}>Delete</button>
                    </span>,
                ])} />
            </Panel>
        </PortalLayout>
    );
}
