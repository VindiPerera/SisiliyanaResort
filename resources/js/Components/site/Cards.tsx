import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { ButtonLink } from '@/Components/ui/Button';
import { fallbackPhoto, price, roomPhoto } from '@/lib/content';
import type { Room } from '@/lib/content';
import { useResort } from '@/lib/useResort';

export function RoomCard({ room }: { room: Room }) {
    return (
        <article className="lift flex flex-col gap-3 rounded-card border border-line bg-surface p-4">
            {/* Same name on the detail page, so the photo moves across during the transition. */}
            <img src={roomPhoto(room)} alt={room.name} loading="lazy" className="aspect-4/3 rounded-2xl object-cover" style={{ viewTransitionName: `room-${room.slug}` }} />
            <h3 className="font-display text-3xl font-bold text-gold-light">{room.name}</h3>
            <p className="leading-relaxed text-muted-dark">{room.bed} · sleeps {room.sleeps}</p>
            <p className="font-extrabold">{price(room.price, '/ night')}</p>
            <Link href={`/rooms/${room.slug}`} className="gold mt-auto rounded-pill py-3.5 text-center text-sm font-extrabold">View room</Link>
        </article>
    );
}

export function PhotoCard({ image, title, href, children }: { image: string | null; title: string; href?: string; children: ReactNode }) {
    return (
        <article className="lift flex flex-col overflow-hidden rounded-card border border-line bg-surface">
            <img src={image ?? fallbackPhoto} alt={title} loading="lazy" className="aspect-4/3 w-full object-cover" />
            <div className="flex flex-1 flex-col gap-3 p-6">
                <h3 className="font-display text-3xl font-bold text-gold-light">{title}</h3>
                {children}
                {href && <Link href={href} className="text-center font-extrabold text-gold-light">Full details →</Link>}
            </div>
        </article>
    );
}

export function CallAction({ label }: { label: string }) {
    const resort = useResort();

    return <ButtonLink href={resort.tel} className="mt-auto">{label}</ButtonLink>;
}
