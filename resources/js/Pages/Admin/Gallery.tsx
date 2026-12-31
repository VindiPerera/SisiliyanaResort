import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { Panel } from '@/Components/portal/Blocks';
import { PhotoInput } from '@/Components/portal/PhotoInput';
import { Button } from '@/Components/ui/Button';
import { Input, Select } from '@/Components/ui/Field';
import { FormError } from '@/Components/ui/FormError';
import PortalLayout from '@/Layouts/PortalLayout';
import type { Shot } from '@/lib/content';

export default function Gallery({ photos }: { photos: Shot[] }) {
    const form = useForm({ category: 'Resort', alt: '', photo: null as File | null });
    const [round, setRound] = useState(0);

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/admin/gallery', { forceFormData: true, preserveScroll: true, onSuccess: () => { form.reset(); setRound(round + 1); } });
    };

    return (
        <PortalLayout title="Manage gallery">
            <Panel title="Add a photo">
                <form onSubmit={submit} className="grid grid-cols-1 max-w-3xl gap-4 sm:grid-cols-2">
                    <div className="sm:col-span-2"><FormError errors={form.errors} /></div>
                    <Select label="Category" value={form.data.category} onChange={(e) => form.setData('category', e.target.value)}>
                        {['Resort', 'Rooms', 'Food', 'Day-outs', 'Weddings'].map((c) => <option key={c}>{c}</option>)}
                    </Select>
                    <Input label="What the photo shows" required value={form.data.alt} onChange={(e) => form.setData('alt', e.target.value)} />
                    <div className="sm:col-span-2"><PhotoInput key={round} label="Photo" onPick={(files) => form.setData('photo', files[0] ?? null)} /></div>
                    <Button type="submit" variant="portal" disabled={form.processing || !form.data.photo}>Upload</Button>
                </form>
            </Panel>
            <Panel title={`${photos.length} photos`}>
                <div className="grid grid-cols-2 gap-4 md:grid-cols-4">
                    {photos.map((p) => (
                        <figure key={p.id} className="text-sm">
                            <img src={p.path} alt={p.alt} loading="lazy" className="aspect-4/3 w-full rounded-lg object-cover" />
                            <figcaption className="mt-1">{p.category} · {p.alt}</figcaption>
                            <button type="button" className="cursor-pointer font-extrabold text-[#7a1f10]" onClick={() => window.confirm('Remove this photo?') && router.delete(`/admin/gallery/${p.id}`, { preserveScroll: true })}>Delete</button>
                        </figure>
                    ))}
                </div>
            </Panel>
        </PortalLayout>
    );
}
