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

export default function PackageForm({ item, rooms }: { item: Item | null; rooms: { id: number; name: string }[] }) {
    const form = useForm({
        kind: item?.kind ?? 'room', room_type_id: String(item?.room_type_id ?? rooms[0]?.id ?? ''), description: item?.description ?? '', terms: item?.terms ?? '',
        min_nights: item?.min_nights?.toString() ?? '', max_guests: item?.max_guests?.toString() ?? '', valid_from: item?.valid_from ?? '', valid_to: item?.valid_to ?? '',
        keep: item?.photos ?? [], new_photos: [] as File[], name: item?.name ?? '', text: item?.text ?? '', price: item?.price?.toString() ?? '', unit: item?.unit ?? 'per night',
        hours: item?.hours ?? '', capacity: item?.capacity?.toString() ?? '', event_date: item?.event_date ?? '',
        includes: Object.entries(item?.includes ?? {}).map(([k, v]) => (v === '✓' ? k : `${k}: ${v}`)).join('\n'),
        is_published: item?.is_published ?? true, photo: null as File | null,
    });
    const { kind } = form.data;
    const field = (name: 'kind' | 'name' | 'text' | 'price' | 'unit' | 'hours' | 'capacity' | 'event_date' | 'includes' | 'room_type_id' | 'description' | 'terms' | 'min_nights' | 'max_guests' | 'valid_from' | 'valid_to') => ({
        value: form.data[name], onChange: (e: { target: { value: string } }) => form.setData(name, e.target.value), error: form.errors[name],
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.transform((d) => ({
            ...d, price: d.price || null, capacity: d.capacity === '' ? null : d.capacity, event_date: d.event_date || null,
            is_published: d.is_published ? 1 : 0, room_type_id: d.kind === 'room' ? d.room_type_id : null,
            min_nights: d.min_nights || null, max_guests: d.max_guests || null, valid_from: d.valid_from || null, valid_to: d.valid_to || null, ...(item && { _method: 'put' }),
        }));
        form.post(item ? `/admin/packages/${item.id}` : '/admin/packages', { forceFormData: true });
    };

    return (
        <PortalLayout title={item ? `Edit ${item.name}` : 'Add package'}>
            <Panel>
                <form onSubmit={submit} className="grid grid-cols-1 max-w-3xl gap-4 sm:grid-cols-2">
                    <div className="sm:col-span-2"><FormError errors={form.errors} /></div>
                    <Select label="Package type" value={kind} error={form.errors.kind} onChange={(e) => form.setData({ ...form.data, kind: e.target.value, unit: e.target.value === 'room' ? 'per night' : e.target.value === 'pool' ? 'per hour' : 'per person' })}>
                        <option value="room">Room package</option>
                        <option value="dayout">Day-out</option>
                        <option value="pool">Pool by the hour</option>
                        <option value="wedding">Wedding hall</option>
                        <option value="special">Special (Children’s Day, New Year…)</option>
                    </Select>
                    <Input label="Name" required {...field('name')} />
                    <div className="sm:col-span-2"><Input label="Short description" required {...field('text')} /></div>
                    <Input label="Price (LKR, empty = Call for rates)" type="number" min={1} {...field('price')} />
                    <Select label="Price is" {...field('unit')}>{(kind === 'room' ? ['per night', 'per stay'] : kind === 'pool' ? ['per hour', 'per person per hour'] : ['per person', 'per adult', 'per couple', 'per plate']).map((u) => <option key={u}>{u}</option>)}</Select>
                    {kind === 'room' && <>
                        <Select label="Room" required {...field('room_type_id')}>{rooms.map((r) => <option key={r.id} value={r.id}>{r.name}</option>)}</Select>
                        <Input label="Fewest nights" type="number" min={1} {...field('min_nights')} />
                        <Input label="Most guests per room" type="number" min={1} {...field('max_guests')} />
                    </>}
                    {kind === 'pool' && <Input label="Most people at one time" type="number" min={1} {...field('capacity')} />}
                    {(kind === 'dayout' || kind === 'special') && <><Input label="Time" placeholder="9 am to 5 pm" {...field('hours')} /><Input label="Most guests per day" type="number" min={0} {...field('capacity')} /></>}
                    {kind === 'special' && <Input label="Date (hidden from the website after this day)" type="date" {...field('event_date')} />}
                    <Input label="Offered from (optional)" type="date" {...field('valid_from')} />
                    <Input label="Offered until (hidden after this day)" type="date" {...field('valid_to')} />
                    <div className="sm:col-span-2"><Textarea label="Full description" rows={5} {...field('description')} /></div>
                    <div className="sm:col-span-2"><Textarea label="Terms (payment, cancellation…)" rows={3} {...field('terms')} /></div>
                    <div className="sm:col-span-2"><Textarea label="What is included (one per line, e.g. “Lunch: Buffet” or “Pool”)" rows={5} {...field('includes')} /></div>
                    {item?.photo && <img src={item.photo} alt="Current" className="h-32 rounded-lg object-cover sm:col-span-2 sm:justify-self-start" />}
                    <div className="sm:col-span-2"><PhotoInput label={item?.photo ? 'Replace photo' : 'Photo'} onPick={(files) => form.setData('photo', files[0] ?? null)} error={form.errors.photo} /></div>
                    {(item?.photos?.length ?? 0) > 0 && (
                        <fieldset className="flex flex-wrap gap-3 sm:col-span-2">
                            <legend className="mb-1 text-xs font-extrabold">Extra photos (untick to remove)</legend>
                            {item!.photos!.map((src) => (
                                <label key={src} className="flex flex-col items-center gap-1">
                                    <img src={src} alt="" className="h-24 w-32 rounded-lg object-cover" />
                                    <input type="checkbox" aria-label="Keep photo" checked={form.data.keep.includes(src)} onChange={() => form.setData('keep', form.data.keep.includes(src) ? form.data.keep.filter((s) => s !== src) : [...form.data.keep, src])} />
                                </label>
                            ))}
                        </fieldset>
                    )}
                    <div className="sm:col-span-2"><PhotoInput label="Add more photos" multiple onPick={(files) => form.setData('new_photos', files)} /></div>
                    <label className="flex items-center gap-2 text-sm font-semibold sm:col-span-2"><input type="checkbox" checked={form.data.is_published} onChange={(e) => form.setData('is_published', e.target.checked)} />Show on website</label>
                    <Button type="submit" variant="portal" disabled={form.processing}>Save package</Button>
                    <ButtonLink href="/admin/packages" variant="outline">Cancel</ButtonLink>
                </form>
            </Panel>
        </PortalLayout>
    );
}
