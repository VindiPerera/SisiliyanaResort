import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Panel } from '@/Components/portal/Blocks';
import { BookingTable } from '@/Components/portal/BookingTable';
import { Button, ButtonLink } from '@/Components/ui/Button';
import { Input, Textarea } from '@/Components/ui/Field';
import { FormError } from '@/Components/ui/FormError';
import PortalLayout from '@/Layouts/PortalLayout';
import type { Row } from '@/lib/bookings';

type Person = { id: number; name: string; phone: string; email: string | null; address: string | null; notes: string | null; id_number: string | null };

export default function Customer({ customer: c, bookings, canEdit, seesId }: { customer: Person; bookings: Row[]; canEdit: boolean; seesId: boolean }) {
    const form = useForm({ name: c.name, phone: c.phone, email: c.email ?? '', address: c.address ?? '', notes: c.notes ?? '', id_number: c.id_number ?? '' });
    const field = (name: keyof typeof form.data) => ({ value: form.data[name], onChange: (e: { target: { value: string } }) => form.setData(name, e.target.value), error: form.errors[name], disabled: !canEdit });

    const save = (e: FormEvent) => {
        e.preventDefault();
        form.put(`/admin/customers/${c.id}`, { preserveScroll: true });
    };

    return (
        <PortalLayout title={c.name} action={<ButtonLink href={`/admin/bookings/new?customer=${c.id}`} variant="portal">New booking for them</ButtonLink>}>
            <Panel title="Details">
                <form onSubmit={save} className="grid max-w-3xl gap-4 sm:grid-cols-2">
                    <div className="sm:col-span-2"><FormError errors={form.errors} /></div>
                    <Input label="Name" required {...field('name')} />
                    <Input label="Mobile" type="tel" required {...field('phone')} />
                    <Input label="Email" type="email" {...field('email')} />
                    {seesId && <Input label="NIC or passport number" {...field('id_number')} />}
                    <div className="sm:col-span-2"><Input label="Address" {...field('address')} /></div>
                    <div className="sm:col-span-2"><Textarea label="Notes and preferences (shown when they book again)" {...field('notes')} /></div>
                    {canEdit && <Button type="submit" variant="portal" disabled={form.processing}>Save</Button>}
                </form>
            </Panel>
            <Panel title="Bookings"><BookingTable rows={bookings} /></Panel>
        </PortalLayout>
    );
}
