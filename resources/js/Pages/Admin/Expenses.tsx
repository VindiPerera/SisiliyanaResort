import { useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { DataTable, Panel } from '@/Components/portal/Blocks';
import { DateRange } from '@/Components/portal/DateRange';
import { Button } from '@/Components/ui/Button';
import { Input, Select } from '@/Components/ui/Field';
import { FormError } from '@/Components/ui/FormError';
import PortalLayout from '@/Layouts/PortalLayout';
import { lkr, today, voidEntry } from '@/lib/bookings';

type Expense = { id: number; spent_on: string; category: string; description: string; method: string; amount: number; reference: string | null; voided: boolean; void_reason: string | null };
type Props = { from: string; to: string; expenses: Expense[]; categories: string[]; methods: Record<string, string> };

export default function Expenses({ from, to, expenses, categories, methods }: Props) {
    const { props } = usePage<{ staff: { prices: boolean } }>();
    const form = useForm({ spent_on: today(), category: categories[0], description: '', method: 'cash', amount: '', reference: '' });
    const field = (name: keyof typeof form.data) => ({ value: form.data[name], onChange: (e: { target: { value: string } }) => form.setData(name, e.target.value), error: form.errors[name] });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/admin/expenses', { preserveScroll: true, onSuccess: () => form.reset() });
    };

    return (
        <PortalLayout title="Expenses">
            <FormError errors={(props.errors ?? {}) as Record<string, string>} />
            <Panel title="Record money paid out">
                <form onSubmit={submit} className="grid items-start gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    <Input label="Date" type="date" required max={today()} {...field('spent_on')} />
                    <Select label="Category" {...field('category')}>{categories.map((c) => <option key={c}>{c}</option>)}</Select>
                    <Input label="Description" required {...field('description')} />
                    <Input label="Amount (LKR)" type="number" min={1} required {...field('amount')} />
                    <Select label="Paid by" {...field('method')}>{Object.entries(methods).map(([k, v]) => <option key={k} value={k}>{v}</option>)}</Select>
                    <Input label="Bill or voucher number" {...field('reference')} />
                    <Button type="submit" variant="portal" disabled={form.processing}>Save expense</Button>
                </form>
            </Panel>
            <DateRange url="/admin/expenses" from={from} to={to} />
            <Panel title={`Total ${lkr(expenses.reduce((sum, e) => sum + (e.voided ? 0 : e.amount), 0))}`}>
                <DataTable
                    columns={['Date', 'Category', 'Description', 'Paid by', 'Amount', '']}
                    empty={<p className="text-sm text-muted-light">No expenses in these dates.</p>}
                    rows={expenses.map((e) => [
                        e.spent_on, e.category,
                        <span className={e.voided ? 'line-through opacity-60' : ''}>{[e.description, e.reference, e.voided && `void: ${e.void_reason}`].filter(Boolean).join(' · ')}</span>,
                        methods[e.method], lkr(e.amount),
                        props.staff.prices && !e.voided && <button type="button" className="cursor-pointer font-extrabold text-[#7a1f10]" onClick={() => voidEntry(`/admin/expenses/${e.id}/void`, e.description)}>Void</button>,
                    ])}
                />
            </Panel>
        </PortalLayout>
    );
}
