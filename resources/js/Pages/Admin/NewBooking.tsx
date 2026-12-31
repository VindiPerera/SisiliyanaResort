import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { Panel } from '@/Components/portal/Blocks';
import { Button } from '@/Components/ui/Button';
import { Input, Select, Textarea } from '@/Components/ui/Field';
import { FormError } from '@/Components/ui/FormError';
import { StateBlock } from '@/Components/ui/States';
import PortalLayout from '@/Layouts/PortalLayout';
import { lkr, today, typeLabels } from '@/lib/bookings';

type Props = {
    types: string[];
    roomTypes: { id: number; name: string; quantity: number }[];
    packages: { id: number; name: string; kind: string; room_type_id: number | null; price: number | null; unit: string }[];
    times: string[];
    poolHours: [number, number];
    editing: { id: number; reference: string } | null;
    values: Record<string, string>;
};
type Found = { name: string; email: string | null; notes: string | null; upcoming: string[] } | null;

const clock = (hour: number) => `${((hour + 11) % 12) + 1}:00 ${hour % 24 < 12 ? 'am' : 'pm'}`;

/** New bookings, and changes to one already made. */
export default function NewBooking({ types, roomTypes, packages, times, poolHours: [open, close], editing, values }: Props) {
    const form = useForm({
        type: types[0] ?? '', room_type_id: String(roomTypes[0]?.id ?? ''), package_id: '', rooms: '1', unit: '', date: '', end_date: '', time: '', start_hour: '', hours: '1',
        guests: '2', children: '0', name: '', phone: '', email: '', notes: '', walk_in: false, reprice: true, ...values,
    });
    const [found, setFound] = useState<Found>(null);
    const { type } = form.data;
    const inHouse = values.status === 'checked_in';
    type Text = Exclude<keyof typeof form.data, 'walk_in' | 'reprice'>;
    const field = (name: Text) => ({ value: String(form.data[name]), onChange: (e: { target: { value: string } }) => form.setData(name, e.target.value), error: (form.errors as Record<string, string>)[name] });
    const roomCount = roomTypes.find((r) => String(r.id) === form.data.room_type_id)?.quantity ?? 0;

    const lookup = async () => {
        if (editing || form.data.phone.replace(/\D/g, '').length < 9) return;
        const response = await fetch(`/admin/customers/lookup?phone=${encodeURIComponent(form.data.phone)}`, { headers: { Accept: 'application/json' } });
        if (!response.ok) return;
        const customer = (await response.json()) as Found;
        setFound(customer?.name ? customer : null);
        if (customer?.name) form.setData((d) => ({ ...d, name: d.name || customer.name, email: d.email || (customer.email ?? '') }));
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.transform((d) => ({ ...d, package_id: d.package_id || null, unit: d.unit || null, walk_in: d.walk_in && d.date === today() }));
        if (editing) form.put(`/admin/bookings/${editing.id}/details`);
        else form.post('/admin/bookings');
    };

    const title = editing ? `Change ${editing.reference}` : 'New booking';

    if (!type) return <PortalLayout title={title}><StateBlock kind="forbidden" /></PortalLayout>;

    return (
        <PortalLayout title={title}>
            <Panel title={editing ? 'Dates, room and guest' : 'Phone or walk-in booking'}>
                <form onSubmit={submit} className="grid grid-cols-1 max-w-3xl gap-4 sm:grid-cols-2">
                    <div className="sm:col-span-2"><FormError errors={form.errors} /></div>
                    <Select label="Type" value={type} disabled={Boolean(editing)} onChange={(e) => form.setData({ ...form.data, type: e.target.value, package_id: '' })}>{types.map((t) => <option key={t} value={t}>{typeLabels[t]}</option>)}</Select>
                    {type === 'room' && (
                        <>
                            <Select label="Room type" value={form.data.room_type_id} error={form.errors.room_type_id} onChange={(e) => form.setData({ ...form.data, room_type_id: e.target.value, package_id: '', unit: '' })}>{roomTypes.map((r) => <option key={r.id} value={r.id}>{r.name}</option>)}</Select>
                            <Select label="Room package (optional)" {...field('package_id')}>
                                <option value="">Room only</option>
                                {packages.filter((p) => p.kind === 'room' && String(p.room_type_id) === form.data.room_type_id).map((p) => <option key={p.id} value={p.id}>{p.name}{p.price !== null && ` · ${lkr(p.price)} ${p.unit}`}</option>)}
                            </Select>
                        </>
                    )}
                    {(type === 'dayout' || type === 'pool' || type === 'wedding') && (
                        <Select label="Package" required={type !== 'wedding'} {...field('package_id')}>
                            <option value="">Choose</option>
                            {packages.filter((p) => p.kind === type || (type === 'dayout' && p.kind === 'special')).map((p) => <option key={p.id} value={p.id}>{p.name}{type === 'pool' && ` · ${p.price === null ? p.unit : `${lkr(p.price)} ${p.unit}`}`}</option>)}
                        </Select>
                    )}
                    <Input label={type === 'room' ? 'Check in' : 'Date'} type="date" required disabled={inHouse} min={editing ? undefined : today()} {...field('date')} />
                    {type === 'room' && (
                        <>
                            <Input label="Check out" type="date" required min={form.data.date || today()} {...field('end_date')} />
                            <Input label="Rooms" type="number" min={1} max={5} required {...field('rooms')} />
                            {form.data.rooms === '1' && (
                                <Select label="Room number" {...field('unit')}>
                                    <option value="">{editing ? 'Keep the same if free' : 'First free'}</option>
                                    {Array.from({ length: roomCount }, (_, i) => <option key={i} value={i + 1}>{i + 1}</option>)}
                                </Select>
                            )}
                        </>
                    )}
                    {type === 'pool' && (
                        <>
                            <Select label="From" required {...field('start_hour')}>
                                <option value="">Choose</option>
                                {Array.from({ length: close - open }, (_, i) => open + i).map((h) => <option key={h} value={h}>{clock(h)}</option>)}
                            </Select>
                            <Input label="Hours" type="number" min={1} max={close - open} required {...field('hours')} />
                            {!packages.some((p) => p.kind === 'pool') && <p className="text-sm font-semibold text-[#7a1f10] sm:col-span-2">No pool rate yet. The owner adds one under Manage packages.</p>}
                        </>
                    )}
                    {type === 'table' && <Select label="Time" required {...field('time')}><option value="">Choose</option>{times.map((t) => <option key={t}>{t}</option>)}</Select>}
                    <Input label={type === 'dayout' ? 'Adults' : 'Guests'} type="number" min={1} required {...field('guests')} />
                    {(type === 'room' || type === 'dayout' || type === 'pool') && <Input label="Children" type="number" min={0} {...field('children')} />}
                    <Input label="Mobile" type="tel" required onBlur={lookup} {...field('phone')} />
                    <Input label="Guest name" required {...field('name')} />
                    <Input label="Email (optional)" type="email" {...field('email')} />
                    {found && (
                        <div role="status" className="rounded-control border border-portal-line bg-portal p-3 text-sm sm:col-span-2">
                            <b>Returning customer: {found.name}.</b> {found.notes}
                            {found.upcoming.length > 0 && <div className="font-semibold text-[#7a1f10]">Already booked: {found.upcoming.join(', ')}. Check this is not a second copy.</div>}
                        </div>
                    )}
                    <div className="sm:col-span-2"><Textarea label="Notes" {...field('notes')} /></div>
                    {editing && (
                        <label className="flex items-center gap-2 text-sm font-semibold sm:col-span-2">
                            <input type="checkbox" checked={form.data.reprice} onChange={(e) => form.setData('reprice', e.target.checked)} />
                            Update the price if nights, rooms, package or guest numbers change (untick to keep the agreed total)
                        </label>
                    )}
                    {!editing && (type === 'room' || type === 'dayout' || type === 'pool') && form.data.date === today() && (
                        <label className="flex items-center gap-2 text-sm font-semibold sm:col-span-2">
                            <input type="checkbox" checked={form.data.walk_in} onChange={(e) => form.setData('walk_in', e.target.checked)} />
                            The guest is here now: check in straight away
                        </label>
                    )}
                    <Button type="submit" variant="portal" disabled={form.processing}>{editing ? 'Save changes' : 'Save booking'}</Button>
                </form>
            </Panel>
        </PortalLayout>
    );
}
