import { DataTable, Panel, StatCard } from '@/Components/portal/Blocks';
import { DateRange } from '@/Components/portal/DateRange';
import PortalLayout from '@/Layouts/PortalLayout';
import { lkr, typeLabels } from '@/lib/bookings';

type Props = {
    from: string; to: string; received: number; spent: number;
    byMethod: [string, number, number][];
    byType: Record<string, number>;
    byCategory: Record<string, number>;
    byDay: [string, number][];
};

const none = <p className="text-sm text-muted-light">Nothing in these dates.</p>;

export default function Reports({ from, to, received, spent, byMethod, byType, byCategory, byDay }: Props) {
    const csv = (name: string) => `/admin/reports/${name}.csv?from=${from}&to=${to}`;

    return (
        <PortalLayout title="Reports">
            <DateRange url="/admin/reports" from={from} to={to} />
            <div className="grid grid-cols-[repeat(auto-fit,minmax(200px,1fr))] gap-3.5">
                <StatCard label="Money received, less refunds (LKR)" value={received.toLocaleString('en-LK')} />
                <StatCard label="Expenses (LKR)" value={spent.toLocaleString('en-LK')} />
                <StatCard label="Net (LKR)" value={(received - spent).toLocaleString('en-LK')} />
            </div>
            <div className="flex flex-wrap gap-4 text-sm font-extrabold text-gold-ink underline">
                <a href={csv('payments')}>Download payments (CSV)</a>
                <a href={csv('expenses')}>Download expenses (CSV)</a>
            </div>
            <Panel title="By payment method">
                <p className="mb-2 text-sm text-muted-light">For one day, the cash row shows what the drawer should have gained.</p>
                <DataTable columns={['Method', 'Received', 'Paid out', 'Net']} rows={byMethod.map(([m, i, o]) => [m, lkr(i), lkr(o), <b>{lkr(i - o)}</b>])} />
            </Panel>
            <div className="grid items-start gap-5 lg:grid-cols-2">
                <Panel title="Income by service">
                    <DataTable columns={['Service', 'Received']} empty={none} rows={Object.entries(byType).map(([k, v]) => [typeLabels[k], lkr(v)])} />
                </Panel>
                <Panel title="Expenses by category">
                    <DataTable columns={['Category', 'Spent']} empty={none} rows={Object.entries(byCategory).map(([k, v]) => [k, lkr(v)])} />
                </Panel>
            </div>
            <Panel title="Income by day">
                <DataTable columns={['Date', 'Received']} empty={none} rows={byDay.map(([d, v]) => [d, lkr(v)])} />
            </Panel>
        </PortalLayout>
    );
}
