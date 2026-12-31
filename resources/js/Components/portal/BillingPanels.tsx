import { router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { DataTable, Panel, StatCard } from '@/Components/portal/Blocks';
import { Button } from '@/Components/ui/Button';
import { Input, Select } from '@/Components/ui/Field';
import { lkr, today, voidEntry } from '@/lib/bookings';

export type Billing = {
    price: number | null; bill: number | null; paid: number; balance: number | null;
    charges: { id: number; description: string; qty: number; unit_price: number; amount: number; category: string; voided: string | null }[];
    payments: { id: number; kind: string; method: string; amount: number; reference: string | null; note: string | null; number: string; paid_on: string; voided: string | null }[];
    methods: Record<string, string>;
    categories: Record<string, string>;
    can: { bill: boolean; owner: boolean };
};

const link = 'font-extrabold text-gold-ink underline';

export function BillingPanels({ bookingId, calledOff, billing: b }: { bookingId: number; calledOff: boolean; billing: Billing }) {
    const pay = useForm({ kind: 'payment', method: 'cash', amount: '', paid_on: today(), reference: '', note: '' });
    const charge = useForm({ category: 'food', description: '', qty: '1', unit_price: '' });
    const url = `/admin/bookings/${bookingId}`;

    const takePayment = (e: FormEvent) => {
        e.preventDefault();
        pay.post(`${url}/payments`, { preserveScroll: true, onSuccess: () => pay.reset() });
    };

    const addCharge = (e: FormEvent) => {
        e.preventDefault();
        charge.post(`${url}/charges`, { preserveScroll: true, onSuccess: () => charge.reset() });
    };

    const bind = <T extends Record<string, string>>(form: { data: T; errors: Partial<Record<keyof T, string>>; setData: (key: never, value: never) => void }, name: keyof T) => ({
        value: form.data[name], error: form.errors[name],
        onChange: (e: { target: { value: string } }) => form.setData(name as never, e.target.value as never),
    });

    const status = b.balance === null ? 'Price not agreed' : b.balance < 0 ? 'Refund due' : b.balance === 0 ? 'Paid in full' : b.paid > 0 ? 'Part paid' : 'Unpaid';

    return (
        <>
            <div className="grid grid-cols-[repeat(auto-fit,minmax(170px,1fr))] gap-3.5">
                <StatCard label="Total bill (LKR)" value={b.bill?.toLocaleString('en-LK') ?? '—'} />
                <StatCard label="Paid (LKR)" value={b.paid.toLocaleString('en-LK')} />
                <StatCard label={`${status} (LKR)`} value={b.balance === null ? '—' : Math.abs(b.balance).toLocaleString('en-LK')} />
            </div>

            <Panel title="Bill">
                <DataTable
                    columns={['Item', 'Qty', 'Price', 'Amount', '']}
                    rows={[
                        [calledOff ? 'Booking price (not charged: called off)' : 'Booking price', 1, lkr(b.price), lkr(b.price), ''],
                        ...b.charges.map((c) => [
                            <span className={c.voided ? 'line-through opacity-60' : ''}>{c.description} <small className="text-muted-light">{b.categories[c.category]}{c.voided && ` · void: ${c.voided}`}</small></span>,
                            c.qty, lkr(c.unit_price), lkr(c.amount),
                            b.can.owner && !c.voided && <button type="button" className="cursor-pointer font-extrabold text-[#7a1f10]" onClick={() => voidEntry(`/admin/charges/${c.id}/void`, c.description)}>Void</button>,
                        ]),
                    ]}
                />
                <div className="mt-3 flex flex-wrap gap-4 text-sm">
                    <a href={`${url}/invoice.pdf`} target="_blank" rel="noreferrer" className={link}>Invoice PDF</a>
                    <a href={`${url}/invoice`} target="_blank" rel="noreferrer" className={link}>Print bill on receipt printer</a>
                </div>
                {b.can.bill && (
                    <form onSubmit={addCharge} className="mt-5 grid items-start gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <Select label="Add to the bill" {...bind(charge, 'category')}>
                            {Object.entries(b.categories).filter(([k]) => k !== 'discount' || b.can.owner).map(([k, v]) => <option key={k} value={k}>{v}</option>)}
                        </Select>
                        <Input label="Description" required {...bind(charge, 'description')} />
                        <Input label="Quantity" type="number" min={1} required {...bind(charge, 'qty')} />
                        <Input label="Price each (LKR)" type="number" min={1} required {...bind(charge, 'unit_price')} />
                        <Button type="submit" variant="portal" disabled={charge.processing}>Add line</Button>
                    </form>
                )}
            </Panel>

            <Panel title="Payments and receipts">
                <DataTable
                    columns={['Receipt', 'Date', 'Method', 'Amount', 'Documents', '']}
                    empty={<p className="text-sm text-muted-light">No money received yet.</p>}
                    rows={b.payments.map((p) => [
                        <span className={p.voided ? 'line-through opacity-60' : 'font-extrabold'}>{p.number}</span>,
                        p.paid_on,
                        [b.methods[p.method], p.reference, p.note, p.voided && `void: ${p.voided}`].filter(Boolean).join(' · '),
                        lkr(p.kind === 'refund' ? -p.amount : p.amount),
                        <span className="flex gap-4">
                            <a href={`/admin/payments/${p.id}/receipt.pdf`} target="_blank" rel="noreferrer" className={link}>PDF</a>
                            <a href={`/admin/payments/${p.id}/receipt`} target="_blank" rel="noreferrer" className={link}>Print</a>
                        </span>,
                        b.can.owner && !p.voided && <button type="button" className="cursor-pointer font-extrabold text-[#7a1f10]" onClick={() => voidEntry(`/admin/payments/${p.id}/void`, p.number)}>Void</button>,
                    ])}
                />
                {b.can.bill && (
                    <form onSubmit={takePayment} className="mt-5 grid items-start gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <Select label="Entry" {...bind(pay, 'kind')}><option value="payment">Payment received</option><option value="refund">Refund given</option></Select>
                        <Input label="Amount (LKR)" type="number" min={1} required {...bind(pay, 'amount')} />
                        <Select label="Method" {...bind(pay, 'method')}>{Object.entries(b.methods).map(([k, v]) => <option key={k} value={k}>{v}</option>)}</Select>
                        <Input label="Date paid" type="date" required max={today()} {...bind(pay, 'paid_on')} />
                        <Input label="Slip or cheque number" {...bind(pay, 'reference')} />
                        <Input label="Note" {...bind(pay, 'note')} />
                        <Button type="submit" variant="portal" disabled={pay.processing}>Save and issue receipt</Button>
                        {pay.data.kind === 'payment' && (b.balance ?? 0) > 0 && <Button variant="outline" onClick={() => pay.setData('amount', String(b.balance))}>Full balance</Button>}
                    </form>
                )}
            </Panel>
        </>
    );
}
