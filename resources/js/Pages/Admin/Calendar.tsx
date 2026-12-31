import { Link, router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { DataTable, Panel } from '@/Components/portal/Blocks';
import { Button } from '@/Components/ui/Button';
import { Input, Select } from '@/Components/ui/Field';
import { FormError } from '@/Components/ui/FormError';
import PortalLayout from '@/Layouts/PortalLayout';
import { today } from '@/lib/bookings';
import { cn } from '@/lib/cn';

type Cell = { booking: number | null; label: string; status: string };
type Props = {
    days: string[];
    rooms: { id: number; name: string; quantity: number }[];
    cells: Record<string, Cell>;
    blocks: { id: number; room: string; from: string; to: string; reason: string }[];
    canEdit: boolean;
};

const colours: Record<string, string> = { pending: 'bg-[#fbe9c4]', confirmed: 'bg-[#dcecd3]', checked_in: 'bg-[#d8e6f7]', checked_out: 'bg-[#e6e2d8]', blocked: 'bg-[#f9dcd3]' };

const shift = (date: string, days: number) => {
    const d = new Date(`${date}T12:00:00`);
    d.setDate(d.getDate() + days);
    return d.toLocaleDateString('en-CA');
};

export default function Calendar({ days, rooms, cells, blocks, canEdit }: Props) {
    const form = useForm({ room_type_id: String(rooms[0]?.id ?? ''), unit: '1', from: today(), to: '', reason: '' });
    const field = (name: keyof typeof form.data) => ({ value: form.data[name], onChange: (e: { target: { value: string } }) => form.setData(name, e.target.value), error: form.errors[name] });
    const go = (from: string) => router.get('/admin/calendar', { from }, { preserveState: true, preserveScroll: true });

    const block = (e: FormEvent) => {
        e.preventDefault();
        form.post('/admin/room-blocks', { preserveScroll: true, onSuccess: () => form.reset() });
    };

    return (
        <PortalLayout title="Room calendar">
            <div className="flex flex-wrap items-end gap-3">
                <Button variant="portal" onClick={() => go(shift(days[0], -14))}>← Earlier</Button>
                <Input label="From" type="date" value={days[0]} onChange={(e) => e.target.value && go(e.target.value)} />
                <Button variant="portal" onClick={() => go(shift(days[0], 14))}>Later →</Button>
            </div>
            <Panel>
                <div className="overflow-x-auto">
                    <table className="border-separate border-spacing-0.5 text-xs">
                        <thead>
                            <tr>
                                <th scope="col" className="sticky left-0 bg-white px-2 text-left">Room</th>
                                {days.map((d) => <th key={d} scope="col" className={cn('min-w-16 px-1 py-1', d === today() && 'rounded bg-gold')}>{new Date(`${d}T12:00:00`).toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short' })}</th>)}
                            </tr>
                        </thead>
                        <tbody>
                            {rooms.flatMap((r) => Array.from({ length: r.quantity }, (_, i) => i + 1).map((unit) => (
                                <tr key={`${r.id}-${unit}`}>
                                    <th scope="row" className="sticky left-0 bg-white px-2 text-left whitespace-nowrap">{r.name} {unit}</th>
                                    {days.map((d) => {
                                        const cell = cells[`${r.id}-${unit}-${d}`];
                                        const text = <span className="block max-w-16 truncate px-1 py-2 font-semibold">{cell?.label}</span>;

                                        return (
                                            <td key={d} title={cell ? `${cell.label} (${cell.status.replace('_', ' ')})` : 'Free'} className={cn('rounded text-center', cell ? colours[cell.status] : 'border border-portal-line')}>
                                                {cell ? (cell.booking ? <Link href={`/admin/bookings/${cell.booking}`}>{text}</Link> : text)
                                                    : canEdit && d >= today() && <Link href={`/admin/bookings/new?type=room&room_type_id=${r.id}&unit=${unit}&date=${d}`} aria-label={`Book ${r.name} ${unit} on ${d}`} className="block py-2 text-muted-light">+</Link>}
                                            </td>
                                        );
                                    })}
                                </tr>
                            )))}
                        </tbody>
                    </table>
                </div>
                <div className="mt-3 flex flex-wrap gap-3 text-xs">
                    {Object.entries(colours).map(([k, c]) => <span key={k} className={cn('rounded-full px-3 py-1 font-extrabold capitalize', c)}>{k.replace('_', ' ')}</span>)}
                </div>
            </Panel>
            {canEdit && (
                <Panel title="Take a room out of use (repairs, owner use)">
                    <form onSubmit={block} className="grid items-start gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <div className="sm:col-span-2 lg:col-span-3"><FormError errors={form.errors} /></div>
                        <Select label="Room type" {...field('room_type_id')}>{rooms.map((r) => <option key={r.id} value={r.id}>{r.name}</option>)}</Select>
                        <Input label="Room number" type="number" min={1} required {...field('unit')} />
                        <Input label="Reason" required {...field('reason')} />
                        <Input label="From" type="date" required min={today()} {...field('from')} />
                        <Input label="Usable again on" type="date" required min={form.data.from} {...field('to')} />
                        <Button type="submit" variant="portal" disabled={form.processing}>Block room</Button>
                    </form>
                    {blocks.length > 0 && (
                        <div className="mt-4">
                            <DataTable columns={['Room', 'From', 'Until', 'Reason', '']} rows={blocks.map((b) => [
                                b.room, b.from, b.to, b.reason,
                                <button type="button" className="cursor-pointer font-extrabold text-gold-ink underline" onClick={() => router.delete(`/admin/room-blocks/${b.id}`, { preserveScroll: true })}>Make available</button>,
                            ])} />
                        </div>
                    )}
                </Panel>
            )}
        </PortalLayout>
    );
}
