import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button, ButtonLink } from '@/Components/ui/Button';
import { Input, Select, Textarea } from '@/Components/ui/Field';
import { FormError } from '@/Components/ui/FormError';
import BookingLayout from '@/Layouts/BookingLayout';
import { money, today } from '@/lib/bookings';
import { useResort } from '@/lib/useResort';

type Props = {
    kind: 'day-out' | 'wedding' | 'table';
    packages: { id: number; name: string; price: number | null; unit: string }[];
    times: string[];
    preset: { date?: string; guests?: string; package?: string };
};

const text = {
    'day-out': ['Book your day out', 'Package, date and guests. We call you to confirm.', 'Request day-out'],
    wedding: ['Tell us about your day', 'We reply with a quotation. The date is yours once we confirm it.', 'Send wedding request'],
    table: ['Reserve a table', 'We confirm by phone or WhatsApp.', 'Request table'],
} as const;

export default function Request({ kind, packages, times, preset }: Props) {
    const resort = useResort();
    const [title, intro, action] = text[kind];
    const form = useForm({
        package_id: String(packages.find((p) => String(p.id) === preset.package)?.id ?? (kind === 'day-out' ? packages[0]?.id : '') ?? ''),
        date: preset.date ?? '', time: '', guests: preset.guests ?? '', children: '0', name: '', phone: '', email: '', notes: '',
    });
    const chosen = packages.find((p) => String(p.id) === form.data.package_id);
    const field = (name: keyof typeof form.data) => ({ value: form.data[name], onChange: (e: { target: { value: string } }) => form.setData(name, e.target.value), error: form.errors[name] });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.transform((data) => ({ ...data, package_id: data.package_id || null }));
        form.post(`/book/${kind}`);
    };

    return (
        <BookingLayout steps={['Details', 'Done']} step={0} title={title} intro={intro}
            summary={<div className="flex flex-col gap-3">
                {chosen && <><h2 className="font-display text-3xl font-bold">{chosen.name}</h2><p className="font-extrabold">{chosen.price === null ? 'Rate confirmed by phone' : `${money(chosen.price)} ${chosen.unit}`}</p></>}
                <p className="text-sm text-muted-dark">Faster by phone?</p>
                <ButtonLink href={resort.tel}>Call {resort.phone}</ButtonLink>
            </div>}>
            <Head title={title} />
            <form onSubmit={submit} className="grid gap-4 sm:grid-cols-2">
                <div className="sm:col-span-2"><FormError errors={form.errors} /></div>
                {kind !== 'table' && (
                    <div className="sm:col-span-2">
                        <Select label="Package" required={kind === 'day-out'} {...field('package_id')}>
                            {kind === 'wedding' && <option value="">Not sure yet</option>}
                            {packages.map((p) => <option key={p.id} value={p.id}>{p.name}</option>)}
                        </Select>
                    </div>
                )}
                <Input label="Date" type="date" required min={today()} {...field('date')} />
                {kind === 'table' && <Select label="Time" required {...field('time')}><option value="">Choose</option>{times.map((t) => <option key={t}>{t}</option>)}</Select>}
                <Input label={kind === 'day-out' ? 'Adults' : 'Guests'} type="number" min={1} required {...field('guests')} />
                {kind === 'day-out' && <Input label="Children" type="number" min={0} {...field('children')} />}
                <Input label="Full name" required autoComplete="name" {...field('name')} />
                <Input label="Mobile" type="tel" required autoComplete="tel" {...field('phone')} />
                <Input label="Email (optional)" type="email" autoComplete="email" {...field('email')} />
                <div className="sm:col-span-2"><Textarea label="Notes" {...field('notes')} /></div>
                <Button type="submit" className="sm:col-span-2" disabled={form.processing}>{action}</Button>
            </form>
        </BookingLayout>
    );
}
