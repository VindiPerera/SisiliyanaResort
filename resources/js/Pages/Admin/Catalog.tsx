import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Panel } from '@/Components/portal/Blocks';
import { Button } from '@/Components/ui/Button';
import { Input } from '@/Components/ui/Field';
import PortalLayout from '@/Layouts/PortalLayout';

type Room = { id: number; name: string; price: number | null; quantity: number };
type Package = { id: number; kind: string; name: string; price: number | null; capacity: number | null; text: string; unit: string };

function RoomRow({ room }: { room: Room }) {
    const form = useForm({ price: room.price?.toString() ?? '', quantity: String(room.quantity) });
    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.transform((d) => ({ ...d, price: d.price || null }));
        form.put(`/admin/catalog/rooms/${room.id}`, { preserveScroll: true });
    };

    return (
        <form onSubmit={submit} className="grid items-end gap-3 border-b border-portal-line py-3 sm:grid-cols-[2fr_1fr_1fr_auto]">
            <b className="self-center">{room.name}</b>
            <Input label="Price per night (LKR)" type="number" min={1} value={form.data.price} onChange={(e) => form.setData('price', e.target.value)} error={form.errors.price} />
            <Input label="How many rooms" type="number" min={0} required value={form.data.quantity} onChange={(e) => form.setData('quantity', e.target.value)} error={form.errors.quantity} />
            <Button type="submit" variant="portal" disabled={form.processing}>Save</Button>
        </form>
    );
}

function PackageRow({ item }: { item: Package }) {
    const form = useForm({ price: item.price?.toString() ?? '', capacity: item.capacity?.toString() ?? '', text: item.text });
    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.transform((d) => ({ ...d, price: d.price || null, capacity: d.capacity === '' ? null : d.capacity }));
        form.put(`/admin/catalog/packages/${item.id}`, { preserveScroll: true });
    };
    const field = (name: keyof typeof form.data) => ({ value: form.data[name], onChange: (e: { target: { value: string } }) => form.setData(name, e.target.value), error: form.errors[name] });

    return (
        <form onSubmit={submit} className="grid items-end gap-3 border-b border-portal-line py-3 lg:grid-cols-[1fr_1fr_1fr_2fr_auto]">
            <b className="self-center">{item.name}</b>
            <Input label={`Price ${item.unit} (LKR)`} type="number" min={1} {...field('price')} />
            {item.kind === 'dayout' ? <Input label="Guests per day" type="number" min={0} {...field('capacity')} /> : <span />}
            <Input label="Description" required {...field('text')} />
            <Button type="submit" variant="portal" disabled={form.processing}>Save</Button>
        </form>
    );
}

export default function Catalog({ rooms, packages }: { rooms: Room[]; packages: Package[] }) {
    return (
        <PortalLayout title="Prices and rooms">
            <p className="text-sm text-muted-light">Changes show on the website at once. Leave a price empty to show “Call for rates”.</p>
            <Panel title="Rooms">{rooms.map((r) => <RoomRow key={r.id} room={r} />)}</Panel>
            {([['dayout', 'Day-out packages'], ['wedding', 'Wedding packages']] as const).map(([kind, title]) => (
                <Panel key={kind} title={title}>{packages.filter((p) => p.kind === kind).map((p) => <PackageRow key={p.id} item={p} />)}</Panel>
            ))}
        </PortalLayout>
    );
}
