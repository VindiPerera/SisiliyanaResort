import { Head, Link } from '@inertiajs/react';
import { RoomCard } from '@/Components/site/Cards';
import { EnquiryForm } from '@/Components/site/EnquiryForm';
import { Section } from '@/Components/site/Section';
import SiteLayout from '@/Layouts/SiteLayout';
import { price, roomPhoto } from '@/lib/content';
import { RoomPackages } from '@/Components/site/RoomPackages';
import type { Package, Room } from '@/lib/content';

export default function RoomDetail({ room, rooms, roomPackages }: { room: Room; rooms: Room[]; roomPackages: Package[] }) {
    return (
        <SiteLayout>
            <Head title={room.name}><meta name="description" content={room.summary} /></Head>
            <div className="mx-auto max-w-7xl px-6 pt-10">
                <Link href="/rooms" className="font-semibold text-gold-light">← All rooms</Link>
                <h1 className="my-5 font-display text-5xl font-bold md:text-6xl">{room.name}</h1>
                <img src={roomPhoto(room)} alt={room.name} className="max-h-[30rem] w-full rounded-3xl object-cover" style={{ viewTransitionName: `room-${room.slug}` }} />
                {(room.photos?.length ?? 0) > 1 && (
                    <div className="mt-4 grid grid-cols-2 gap-4 md:grid-cols-4">
                        {room.photos!.slice(1).map((src) => <img key={src} src={src} alt={room.name} loading="lazy" className="aspect-4/3 w-full rounded-2xl object-cover" />)}
                    </div>
                )}
                <div className="mt-10 flex flex-col gap-10 lg:flex-row">
                    <div className="flex-[1.6]">
                        <h2 className="font-display text-4xl font-bold">The room</h2>
                        <p className="mt-3 text-muted-dark">{room.summary} {room.bed}, sleeps {room.sleeps}.</p>
                        {room.description && <p className="mt-4 leading-relaxed whitespace-pre-line text-muted-dark">{room.description}</p>}
                        <ul className="mt-6 grid grid-cols-2 gap-3 md:grid-cols-3">
                            {room.amenities.map((a) => <li key={a} className="rounded-control border border-line px-4 py-3 text-sm">{a}</li>)}
                        </ul>
                        <p className="mt-6 text-sm text-muted-dark">Check-in 1 pm to 2 pm · Check-out 11 am to 12 noon · Cots and extra beds are not available.</p>
                    </div>
                    <div className="flex-1">
                        <p className="mb-3 font-display text-3xl font-bold text-gold-light">{price(room.price, '/ night')}</p>
                        <EnquiryForm subject={`Room enquiry: ${room.name}`} fields={[
                            { name: 'name', label: 'Your name', required: true },
                            { name: 'in', label: 'Check in', type: 'date', required: true },
                            { name: 'out', label: 'Check out', type: 'date', required: true },
                            { name: 'guests', label: 'Guests', type: 'number', required: true },
                        ]} />
                    </div>
                </div>
            </div>
            <RoomPackages packages={roomPackages} />
            <Section title="You may also like" className="pb-20">
                <div className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">{rooms.filter((r) => r.slug !== room.slug).slice(0, 3).map((r) => <RoomCard key={r.slug} room={r} />)}</div>
            </Section>
        </SiteLayout>
    );
}
