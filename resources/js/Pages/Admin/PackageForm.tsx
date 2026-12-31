import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Panel } from '@/Components/portal/Blocks';
import { PhotoInput } from '@/Components/portal/PhotoInput';
import { Button, ButtonLink } from '@/Components/ui/Button';
import { Input, Select, Textarea } from '@/Components/ui/Field';
import { FormError } from '@/Components/ui/FormError';
import PortalLayout from '@/Layouts/PortalLayout';
import type { Package } from '@/lib/content';

type Item = Package & { kind: string; capacity: number | null; is_published: boolean };

export default function PackageForm({ item }: { item: Item | null }) {
    const form = useForm({
        kind: item?.kind ?? 'dayout', name: item?.name ?? '', text: item?.text ?? '', price: item?.price?.toString() ?? '', unit: item?.unit ?? 'per person',
        hours: item?.hours ?? '', capacity: item?.capacity?.toString() ?? '', event_date: item?.event_date ?? '',
        includes: Object.entries(item?.includes ?? {}).map(([k, v]) => (v === '✓' ? k : `${k}: ${v}`)).join('\n'),
        is_published: item?.is_published ?? true, photo: null as File | null,
    });
    const { kind } = form.data;
    const field = (name: 'kind' | 'name' | 'text' | 'price' | 'unit' | 'hours' | 'capacity' | 'event_date' | 'includes') => ({
        value: form.data[name], onChange: (e: { target: { value: string } }) => form.setData(name, e.target.value), error: form.errors[name],
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.transform((d) => ({
            ...d, price: d.price || null, capacity: d.capacity === '' ? null : d.capacity, event_date: d.event_date || null,
            is_published: d.is_published ? 1 : 0, ...(item && { _method: 'put' }),
        }));
        form.post(item ? `/admin/packages/${item.id}` : '/admin/packages', { forceFormData: true });
    };

    return (
        <PortalLayout title={item ? `Edit ${item.name}` : 'Add package'}>
            <Panel>
                <form onSubmit={submit} className="grid grid-cols-1 max-w-3xl gap-4 sm:grid-cols-2">
                    <div className="sm:col-span-2"><FormError errors={form.errors} /></div>
                    <Select label="Package type" {...field('kind')}>
                        <option value="dayout">Day-out</option>
                        <option value="wedding">Wedding hall</option>
                        <option value="special">Special (Children’s Day, New Year…)</option>
                    </Select>
                    <Input label="Name" required {...field('name')} />
                    <div className="sm:col-span-2"><Input label="Short description" required {...field('text')} /></div>
                    <Input label="Price (LKR, empty = Call for rates)" type="number" min={1} {...field('price')} />
                    <Select label="Price is" {...field('unit')}>{['per person', 'per adult', 'per couple', 'per plate'].map((u) => <option key={u}>{u}</option>)}</Select>
                    {kind !== 'wedding' && <><Input label="Time" placeholder="9 am to 5 pm" {...field('hours')} /><Input label="Most guests per day" type="number" min={0} {...field('capacity')} /></>}
                    {kind === 'special' && <Input label="Date (hidden from the website after this day)" type="date" {...field('event_date')} />}
                    <div className="sm:col-span-2"><Textarea label="What is included (one per line, e.g. “Lunch: Buffet” or “Pool”)" rows={5} {...field('includes')} /></div>
                    {item?.photo && <img src={item.photo} alt="Current" className="h-32 rounded-lg object-cover sm:col-span-2 sm:justify-self-start" />}
                    <div className="sm:col-span-2"><PhotoInput label={item?.photo ? 'Replace photo' : 'Photo'} onPick={(files) => form.setData('photo', files[0] ?? null)} error={form.errors.photo} /></div>
                    <label className="flex items-center gap-2 text-sm font-semibold sm:col-span-2"><input type="checkbox" checked={form.data.is_published} onChange={(e) => form.setData('is_published', e.target.checked)} />Show on website</label>
                    <Button type="submit" variant="portal" disabled={form.processing}>Save package</Button>
                    <ButtonLink href="/admin/packages" variant="outline">Cancel</ButtonLink>
                </form>
            </Panel>
        </PortalLayout>
    );
}
