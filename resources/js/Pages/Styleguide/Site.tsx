import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import { Button, ButtonLink } from '@/Components/ui/Button';
import { Input, Select, Textarea } from '@/Components/ui/Field';
import { PhotoSlot } from '@/Components/ui/PhotoSlot';
import { Pills } from '@/Components/ui/Pills';
import { Reveal } from '@/Components/ui/Reveal';
import { Skeleton, StateBlock } from '@/Components/ui/States';
import { StatusBadge } from '@/Components/ui/StatusBadge';
import { Toast } from '@/Components/ui/Toast';
import SiteLayout from '@/Layouts/SiteLayout';

const colours = ['bg-night', 'bg-surface', 'bg-gold', 'bg-gold-light', 'bg-gold-ink', 'bg-ivory', 'bg-portal'];
const filters = ['All rooms', 'Couple', 'Family', 'With view'] as const;

export default function Styleguide() {
    const [filter, setFilter] = useState<(typeof filters)[number]>('All rooms');
    const [saved, setSaved] = useState('');

    return (
        <SiteLayout>
            <Head title="Design system" />
            <Toast message={saved} />
            <div className="mx-auto flex max-w-7xl flex-col gap-10 px-6 py-12">
                <h1 className="font-display text-6xl font-bold">Design system and states</h1>
                <p className="flex gap-5 text-gold-light">
                    <Link href="/styleguide/booking">Booking layout</Link>
                    <Link href="/styleguide/portal">Portal layout</Link>
                </p>
                <div className="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-7">
                    {colours.map((c) => (
                        <div key={c} className="overflow-hidden rounded-2xl border border-line-strong">
                            <div className={`h-20 ${c}`} />
                            <div className="p-2 text-xs">{c.slice(3)}</div>
                        </div>
                    ))}
                </div>
                <div className="flex flex-wrap items-center gap-4">
                    <Button onClick={() => setSaved('Saved.')}>Primary (shows toast)</Button>
                    <Button variant="outline">Secondary</Button>
                    <Button pulse size="lg">Pulsing hotline</Button>
                    <ButtonLink href="#cards" variant="dark">Dark</ButtonLink>
                </div>
                <Pills label="Room filter" options={filters} value={filter} onChange={setFilter} />
                <div className="grid gap-4 rounded-card bg-ivory p-6 text-ink md:grid-cols-3">
                    <Input label="Date" type="date" />
                    <Select label="Guests"><option>2 adults</option></Select>
                    <Input label="Mobile" error="Enter a mobile number." />
                    <div className="md:col-span-3"><Textarea label="Notes" placeholder="How can we help?" /></div>
                </div>
                <div className="flex flex-wrap gap-3">
                    {(['confirmed', 'pending', 'checked_in', 'checked_out', 'cancelled', 'no_show'] as const).map((s) => <StatusBadge key={s} status={s} />)}
                </div>
                <Reveal className="grid gap-6 md:grid-cols-3">
                    {['Deluxe double', 'Family room', 'Stone suite'].map((room) => (
                        <article id="cards" key={room} className="lift rounded-card border border-line bg-surface p-4">
                            <PhotoSlot label={`${room} photo`} className="aspect-4/3" />
                            <h3 className="mt-3 font-display text-3xl font-bold text-gold-light">{room}</h3>
                            <p className="font-extrabold">LKR [rate] / night</p>
                        </article>
                    ))}
                </Reveal>
                <div className="grid gap-3 md:grid-cols-3">
                    <div className="flex flex-col gap-3 rounded-2xl border border-line p-6">
                        <Skeleton className="h-32" />
                        <Skeleton className="h-5 w-2/3" />
                        <Skeleton className="h-5 w-1/2" />
                    </div>
                    {(['empty', 'unavailable', 'error', 'expired', 'forbidden'] as const).map((k) => <StateBlock key={k} kind={k} />)}
                </div>
            </div>
        </SiteLayout>
    );
}
