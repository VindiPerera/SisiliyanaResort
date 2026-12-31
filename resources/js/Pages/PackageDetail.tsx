import { Head, Link } from '@inertiajs/react';
import { CallAction } from '@/Components/site/Cards';
import { ClosingBand } from '@/Components/site/ClosingBand';
import SiteLayout from '@/Layouts/SiteLayout';
import { day, fallbackPhoto, price } from '@/lib/content';
import type { Package } from '@/lib/content';

type Item = Package & { roomType?: never; room_type: { name: string; slug: string; bed: string; sleeps: number } | null };

export default function PackageDetail({ item: p }: { item: Item }) {
    const facts = [
        p.room_type && `${p.room_type.name} · ${p.room_type.bed}`,
        p.max_guests && `Up to ${p.max_guests} guests a room`,
        p.min_nights && `At least ${p.min_nights} ${p.min_nights === 1 ? 'night' : 'nights'}`,
        p.event_date && day(p.event_date),
        p.hours,
        p.valid_from && `From ${day(p.valid_from)}`,
        p.valid_to && `Until ${day(p.valid_to)}`,
    ].filter(Boolean);

    return (
        <SiteLayout>
            <Head title={p.name}><meta name="description" content={p.text} /></Head>
            <div className="mx-auto max-w-5xl px-6 py-10">
                <img src={p.photo ?? fallbackPhoto} alt={p.name} className="max-h-[30rem] w-full rounded-3xl object-cover" />
                <h1 className="mt-8 font-display text-5xl font-bold md:text-6xl">{p.name}</h1>
                <p className="mt-3 text-lg text-muted-dark">{p.text}</p>
                <p className="mt-4 font-display text-3xl font-bold text-gold-light">{price(p.price, p.unit)}</p>
                {facts.length > 0 && <ul className="mt-4 flex flex-wrap gap-3">{facts.map((f) => <li key={String(f)} className="rounded-full border border-line px-4 py-2 text-sm">{f}</li>)}</ul>}
                {p.description && <p className="mt-8 leading-relaxed whitespace-pre-line text-muted-dark">{p.description}</p>}
                {p.includes && (
                    <>
                        <h2 className="mt-10 font-display text-4xl font-bold">What is included</h2>
                        <ul className="mt-4 grid gap-3 sm:grid-cols-2">{Object.entries(p.includes).map(([k, v]) => <li key={k} className="rounded-control border border-line px-4 py-3 text-sm">{v === '✓' ? `✓ ${k}` : `${k}: ${v}`}</li>)}</ul>
                    </>
                )}
                {(p.photos?.length ?? 0) > 0 && (
                    <div className="mt-10 grid grid-cols-2 gap-4 md:grid-cols-3">{p.photos!.map((src) => <img key={src} src={src} alt={p.name} loading="lazy" className="aspect-4/3 w-full rounded-2xl object-cover" />)}</div>
                )}
                {p.terms && (
                    <>
                        <h2 className="mt-10 font-display text-3xl font-bold">Terms</h2>
                        <p className="mt-3 text-sm whitespace-pre-line text-muted-dark">{p.terms}</p>
                    </>
                )}
                <div className="mt-10 flex flex-wrap items-center gap-5">
                    <CallAction label="Call to book this package" />
                    {p.room_type && <Link href={`/rooms/${p.room_type.slug}`} className="font-extrabold text-gold-light">See the room →</Link>}
                </div>
            </div>
            <ClosingBand title="Questions about this package?" text="Call us and ask." />
        </SiteLayout>
    );
}
