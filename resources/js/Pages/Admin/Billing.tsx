import { Link } from '@inertiajs/react';
import { DataTable, Panel, StatCard } from '@/Components/portal/Blocks';
import PortalLayout from '@/Layouts/PortalLayout';
import { lkr } from '@/lib/bookings';

type Due = { id: number; reference: string; name: string; phone: string; status: string; date: string; bill: number; paid: number };
type Recent = { id: number; booking_id: number; kind: string; method: string; amount: number; number: string; paid_on: string; voided: boolean; reference: string; name: string };
type Props = { stats: Record<string, number>; owing: Due[]; refunds: Due[]; recent: Recent[]; methods: Record<string, string> };

const link = 'font-extrabold text-gold-ink underline';

function DueTable({ rows, refund }: { rows: Due[]; refund?: boolean }) {
    return (
        <DataTable
            columns={['Booking', 'Guest', 'Mobile', 'Date', 'Status', 'Bill', 'Paid', refund ? 'To refund' : 'Balance']}
            empty={<p className="text-sm text-muted-light">Nothing here.</p>}
            rows={rows.map((d) => [
                <Link href={`/admin/bookings/${d.id}`} className={link}>{d.reference}</Link>,
                d.name, <a href={`tel:${d.phone}`}>{d.phone}</a>, d.date, d.status.replace('_', ' '), lkr(d.bill), lkr(d.paid), <b>{lkr(Math.abs(d.bill - d.paid))}</b>,
            ])}
        />
    );
}

export default function Billing({ stats, owing, refunds, recent, methods }: Props) {
    return (
        <PortalLayout title="Billing and payments">
            <div className="grid grid-cols-[repeat(auto-fit,minmax(200px,1fr))] gap-3.5">
                {Object.entries(stats).map(([label, value]) => <StatCard key={label} label={`${label} (LKR)`} value={value.toLocaleString('en-LK')} />)}
            </div>
            <Panel title="Money still to collect"><DueTable rows={owing} /></Panel>
            {refunds.length > 0 && <Panel title="Refunds due"><DueTable rows={refunds} refund /></Panel>}
            <Panel title="Latest receipts">
                <DataTable
                    columns={['Receipt', 'Date', 'Booking', 'Guest', 'Method', 'Amount', '']}
                    empty={<p className="text-sm text-muted-light">No money received yet.</p>}
                    rows={recent.map((p) => [
                        <span className={p.voided ? 'line-through opacity-60' : 'font-extrabold'}>{p.number}</span>,
                        p.paid_on,
                        <Link href={`/admin/bookings/${p.booking_id}`} className={link}>{p.reference}</Link>,
                        p.name, methods[p.method], lkr(p.kind === 'refund' ? -p.amount : p.amount),
                        <span className="flex gap-4">
                            <a href={`/admin/payments/${p.id}/receipt.pdf`} target="_blank" rel="noreferrer" className={link}>PDF</a>
                            <a href={`/admin/payments/${p.id}/receipt`} target="_blank" rel="noreferrer" className={link}>Print</a>
                        </span>,
                    ])}
                />
            </Panel>
        </PortalLayout>
    );
}
