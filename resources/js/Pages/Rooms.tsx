import { Head } from '@inertiajs/react';
import { useState } from 'react';
import { RoomCard } from '@/Components/site/Cards';
import { ClosingBand } from '@/Components/site/ClosingBand';
import { PageHero } from '@/Components/site/PageHero';
import { Section } from '@/Components/site/Section';
import { Pills } from '@/Components/ui/Pills';
import SiteLayout from '@/Layouts/SiteLayout';
import { RoomPackages } from '@/Components/site/RoomPackages';
import type { Package, Room } from '@/lib/content';

const filters = { 'All rooms': '', Couple: 'couple', Family: 'family', Suites: 'suite', 'With view': 'view' } as const;

export default function Rooms({ rooms, roomPackages }: { rooms: Room[]; roomPackages: Package[] }) {
    const [filter, setFilter] = useState<keyof typeof filters>('All rooms');
    const tag = filters[filter];

    return (
        <SiteLayout>
            <Head title="Rooms" />
            <PageHero eyebrow="Stay" title="Rooms made for slow mornings" text="Pick your room, then call us. We confirm in one conversation." callLabel="Call to book a room" image="rooms-exterior" />
            <Section>
                <Pills label="Room filter" options={Object.keys(filters) as (keyof typeof filters)[]} value={filter} onChange={setFilter} />
                <div className="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    {rooms.filter((r) => !tag || r.tags.includes(tag)).map((r) => <RoomCard key={r.slug} room={r} />)}
                </div>
            </Section>
            <RoomPackages packages={roomPackages} />
            <ClosingBand title="Not sure which room?" text="Tell us who is coming and we will suggest one." />
        </SiteLayout>
    );
}
