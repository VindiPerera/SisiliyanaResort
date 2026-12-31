import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Panel } from '@/Components/portal/Blocks';
import { Button } from '@/Components/ui/Button';
import { Input, Select, Textarea } from '@/Components/ui/Field';
import { FormError } from '@/Components/ui/FormError';
import { StateBlock } from '@/Components/ui/States';
import PortalLayout from '@/Layouts/PortalLayout';
import { lkr, today, typeLabels } from '@/lib/bookings';

type Props = { types: string[]; roomTypes: { id: number; name: string }[]; packages: { id: number; name: string; kind: string; room_type_id: number | null; price: number | null; unit: string }[]; times: string[] };

export default function NewBooking({ types, roomTypes, packages, times }: Props) {
    const form = useForm({ type: types[0] ?? '', room_type_id: String(roomTypes[0]?.id ?? ''), package_id: '', rooms: '1', date: '', end_date: '', time: '', guests: '2', children: '0', name: '', phone: '', email: '', notes: '' });
    const { type } = form.data;
    const field = (name: keyof typeof form.data) => ({ value: form.data[name], onChange: (e: { target: { value: string } }) => form.setData(name, e.target.value), error: form.errors[name] });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.transform((d) => ({ ...d, package_id: d.package_id || null }));
        form.post('/admin/bookings');
    };

    if (!type) return <PortalLayout title="New booking"><StateBlock kind="forbidden" /></PortalLayout>;

    return (
        <PortalLayout title="New booking">
            <Panel title="Phone or walk-in booking">
                <form onSubmit={submit} className="grid grid-cols-1 max-w-3xl gap-4 sm:grid-cols-2">
                    <div className="sm:col-span-2"><FormError errors={form.errors} /></div>
                    <Select label="Type" value={type} onChange={(e) => form.setData({ ...form.data, type: e.target.value, package_id: '' })}>{types.map((t) => <option key={t} value={t}>{typeLabels[t]}</option>)}</Select>
                    {type === 'room' && (
                        <>
                            <Select label="Room type" value={form.data.room_type_id} error={form.errors.room_type_id} onChange={(e) => form.setData({ ...form.data, room_type_id: e.target.value, package_id: '' })}>{roomTypes.map((r) => <option key={r.id} value={r.id}>{r.name}</option>)}</Select>
                            <Select label="Room package (optional)" {...field('package_id')}>
                                <option value="">Room only</option>
                                {packages.filter((p) => p.kind === 'room' && String(p.room_type_id) === form.data.room_type_id).map((p) => <option key={p.id} value={p.id}>{p.name}{p.price !== null && ` · ${lkr(p.price)} ${p.unit}`}</option>)}
                            </Select>
                        </>
                    )}
                    {(type === 'dayout' || type === 'wedding') && (
                        <Select label="Package" required={type === 'dayout'} {...field('package_id')}>
                            <option value="">Choose</option>
                            {packages.filter((p) => p.kind === type || (type === 'dayout' && p.kind === 'special')).map((p) => <option key={p.id} value={p.id}>{p.name}</option>)}
                        </Select>
                    )}
                    <Input label={type === 'room' ? 'Check in' : 'Date'} type="date" required min={today()} {...field('date')} />
                    {type === 'room' && <><Input label="Check out" type="date" required min={form.data.date || today()} {...field('end_date')} /><Input label="Rooms" type="number" min={1} max={5} required {...field('rooms')} /></>}
                    {type === 'table' && <Select label="Time" required {...field('time')}><option value="">Choose</option>{times.map((t) => <option key={t}>{t}</option>)}</Select>}
                    <Input label={type === 'dayout' ? 'Adults' : 'Guests'} type="number" min={1} required {...field('guests')} />
                    {(type === 'room' || type === 'dayout') && <Input label="Children" type="number" min={0} {...field('children')} />}
                    <Input label="Guest name" required {...field('name')} />
                    <Input label="Mobile" type="tel" required {...field('phone')} />
                    <Input label="Email (optional)" type="email" {...field('email')} />
                    <div className="sm:col-span-2"><Textarea label="Notes" {...field('notes')} /></div>
                    <Button type="submit" variant="portal" disabled={form.processing}>Save booking</Button>
                </form>
            </Panel>
        </PortalLayout>
    );
}
