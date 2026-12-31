import { router, useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Panel } from '@/Components/portal/Blocks';
import { Button, ButtonLink } from '@/Components/ui/Button';
import { Input, Textarea } from '@/Components/ui/Field';
import { FormError } from '@/Components/ui/FormError';
import { StatusBadge } from '@/Components/ui/StatusBadge';
import type { Status } from '@/Components/ui/StatusBadge';
import PortalLayout from '@/Layouts/PortalLayout';
import { BillingPanels } from '@/Components/portal/BillingPanels';
import type { Billing } from '@/Components/portal/BillingPanels';
import { lkr, money, typeLabels } from '@/lib/bookings';
import type { Row } from '@/lib/bookings';

type Detail = Row & { email: string | null; notes: string | null; staff_notes: string | null; children: number; rooms: number | null; source: string; created: string };

const actions: Record<string, string> = { confirmed: 'Confirm', checked_in: 'Check in', checked_out: 'Check out', cancelled: 'Cancel booking', no_show: 'Mark no-show' };

export default function Booking({ booking: b, next, canEdit, billing }: { booking: Detail; next: string[]; canEdit: boolean; billing: Billing }) {
    const { errors } = usePage().props;
    const form = useForm({ total: b.total?.toString() ?? '', staff_notes: b.staff_notes ?? '' });

    const change = (status: string) => {
        if (['cancelled', 'no_show'].includes(status) && !window.confirm(`${actions[status]}? This cannot be undone.`)) return;
        // Paying after check-out is allowed, but should not happen by accident.
        if (status === 'checked_out' && (billing.balance ?? 0) > 0 && !window.confirm(`${lkr(billing.balance)} is still unpaid. Check out anyway?`)) return;
        router.post(`/admin/bookings/${b.id}/status`, { status }, { preserveScroll: true });
    };

    const save = (e: FormEvent) => {
        e.preventDefault();
        form.transform((d) => ({ ...d, total: d.total === '' ? null : d.total }));
        form.put(`/admin/bookings/${b.id}`, { preserveScroll: true });
    };

    const rows = [
        ['Type', [typeLabels[b.type], b.item].filter(Boolean).join(' · ')],
        ['Date', [b.date, b.end_date && `→ ${b.end_date}`, b.time].filter(Boolean).join(' ')],
        ['Guests', b.children ? `${b.guests} + ${b.children} children` : b.guests],
        ...(b.rooms ? [['Rooms', b.rooms]] : []),
        ['Total', money(b.total)],
        ['Email', b.email ?? '—'],
        ['Source', `${b.source} · ${b.created}`],
        ['Guest request', b.notes ?? '—'],
    ];

    return (
        <PortalLayout title={`${b.reference} · ${b.name}`} action={<StatusBadge status={b.status as Status} />}>
            <FormError errors={errors as Record<string, string>} />
            <div className="flex flex-wrap gap-3">
                {next.map((s) => <Button key={s} variant="portal" onClick={() => change(s)}>{actions[s]}</Button>)}
                <ButtonLink href={`tel:${b.phone}`}>Call {b.phone}</ButtonLink>
                <ButtonLink href={`https://wa.me/${b.phone.replace(/\D/g, '').replace(/^0/, '94')}?text=${encodeURIComponent(`Hello ${b.name}, about your booking ${b.reference} at Sisiliyana Stone Resort.`)}`} variant="outline" target="_blank" rel="noreferrer">WhatsApp</ButtonLink>
            </div>
            <div className="grid items-start gap-5 lg:grid-cols-2">
                <Panel title="Details">
                    <dl className="text-sm">
                        {rows.map(([k, v]) => <div key={k} className="flex justify-between gap-6 border-b border-portal-line py-2.5"><dt className="text-muted-light">{k}</dt><dd className="text-right font-semibold">{v}</dd></div>)}
                    </dl>
                </Panel>
                {canEdit && (
                    <Panel title="Price and notes">
                        <form onSubmit={save} className="flex flex-col gap-4">
                            <Input label="Agreed total (LKR)" type="number" min={0} value={form.data.total} onChange={(e) => form.setData('total', e.target.value)} error={form.errors.total} />
                            <Textarea label="Staff notes" value={form.data.staff_notes} onChange={(e) => form.setData('staff_notes', e.target.value)} />
                            <Button type="submit" variant="portal" disabled={form.processing}>Save</Button>
                        </form>
                    </Panel>
                )}
            </div>
            <BillingPanels bookingId={b.id} calledOff={['cancelled', 'no_show'].includes(b.status)} billing={billing} />
        </PortalLayout>
    );
}
