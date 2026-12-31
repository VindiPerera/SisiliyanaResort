import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Panel } from '@/Components/portal/Blocks';
import { PhotoInput } from '@/Components/portal/PhotoInput';
import { Button, ButtonLink } from '@/Components/ui/Button';
import { Input, Textarea } from '@/Components/ui/Field';
import { FormError } from '@/Components/ui/FormError';
import PortalLayout from '@/Layouts/PortalLayout';
import type { Room } from '@/lib/content';

type Editable = Room & { quantity: number; is_published: boolean };

export default function RoomForm({ room }: { room: Editable | null }) {
    const form = useForm({
        name: room?.name ?? '', bed: room?.bed ?? '', sleeps: String(room?.sleeps ?? 2), quantity: String(room?.quantity ?? 1),
        price: room?.price?.toString() ?? '', summary: room?.summary ?? '', description: room?.description ?? '', amenities: room?.amenities.join('\n') ?? '',
        tags: room?.tags ?? [], is_published: room?.is_published ?? true, keep: room?.photos ?? [], new_photos: [] as File[],
    });
    const field = (name: 'name' | 'bed' | 'sleeps' | 'quantity' | 'price' | 'summary' | 'description' | 'amenities') => ({
        value: form.data[name], onChange: (e: { target: { value: string } }) => form.setData(name, e.target.value), error: form.errors[name],
    });
    const toggle = (list: string[], value: string) => (list.includes(value) ? list.filter((v) => v !== value) : [...list, value]);

    const submit = (e: FormEvent) => {
        e.preventDefault();
        // Files cannot be sent with a real PUT, so Laravel is told the method in the body.
        form.transform((d) => ({ ...d, price: d.price || null, is_published: d.is_published ? 1 : 0, ...(room && { _method: 'put' }) }));
        form.post(room ? `/admin/rooms/${room.id}` : '/admin/rooms', { forceFormData: true });
    };

    return (
        <PortalLayout title={room ? `Edit ${room.name}` : 'Add room'}>
            <Panel>
                <form onSubmit={submit} className="grid grid-cols-1 max-w-3xl gap-4 sm:grid-cols-2">
                    <div className="sm:col-span-2"><FormError errors={form.errors} /></div>
                    <Input label="Name" required {...field('name')} />
                    <Input label="Beds" required placeholder="1 king bed" {...field('bed')} />
                    <Input label="Sleeps (guests)" type="number" min={1} required {...field('sleeps')} />
                    <Input label="How many rooms of this type" type="number" min={0} required {...field('quantity')} />
                    <Input label="Price per night (LKR, empty = Call for rates)" type="number" min={1} {...field('price')} />
                    <Input label="Short description" required {...field('summary')} />
                    <div className="sm:col-span-2"><Textarea label="Full description (shown on the room page)" rows={5} {...field('description')} /></div>
                    <div className="sm:col-span-2"><Textarea label="Amenities (one per line)" rows={6} {...field('amenities')} /></div>
                    <fieldset className="flex flex-wrap gap-4 text-sm sm:col-span-2">
                        <legend className="mb-1 text-xs font-extrabold">Website filters</legend>
                        {['couple', 'family', 'suite', 'view'].map((t) => (
                            <label key={t} className="flex items-center gap-2 capitalize"><input type="checkbox" checked={form.data.tags.includes(t)} onChange={() => form.setData('tags', toggle(form.data.tags, t))} />{t}</label>
                        ))}
                    </fieldset>
                    {(room?.photos?.length ?? 0) > 0 && (
                        <fieldset className="flex flex-wrap gap-3 sm:col-span-2">
                            <legend className="mb-1 text-xs font-extrabold">Current photos (untick to remove)</legend>
                            {room!.photos!.map((src) => (
                                <label key={src} className="flex flex-col items-center gap-1">
                                    <img src={src} alt="" className="h-24 w-32 rounded-lg object-cover" />
                                    <input type="checkbox" aria-label="Keep photo" checked={form.data.keep.includes(src)} onChange={() => form.setData('keep', toggle(form.data.keep, src))} />
                                </label>
                            ))}
                        </fieldset>
                    )}
                    <div className="sm:col-span-2"><PhotoInput label="Add photos" multiple onPick={(files) => form.setData('new_photos', files)} /></div>
                    <label className="flex items-center gap-2 text-sm font-semibold sm:col-span-2"><input type="checkbox" checked={form.data.is_published} onChange={(e) => form.setData('is_published', e.target.checked)} />Show on website</label>
                    <Button type="submit" variant="portal" disabled={form.processing}>Save room</Button>
                    <ButtonLink href="/admin/rooms" variant="outline">Cancel</ButtonLink>
                </form>
            </Panel>
        </PortalLayout>
    );
}
