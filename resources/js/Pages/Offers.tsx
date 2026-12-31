import { Head } from '@inertiajs/react';
import { CallAction, PhotoCard } from '@/Components/site/Cards';
import { PageHero } from '@/Components/site/PageHero';
import { Section } from '@/Components/site/Section';
import SiteLayout from '@/Layouts/SiteLayout';
import type { Offer } from '@/lib/content';

export default function Offers({ offers }: { offers: Offer[] }) {
    return (
        <SiteLayout>
            <Head title="Offers" />
            <PageHero eyebrow="Offers" title="More reasons to come now" text="Ask about offers across rooms, dining, day-outs and weddings." callLabel="Call to ask about offers" image="garden-walk" />
            <Section className="pb-20">
                <div className="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    {offers.map((o) => (
                        <PhotoCard key={o.code} image={o.photo} title={o.title}>
                            <p className="text-muted-dark">{o.text}</p>
                            <CallAction label={`Call with code ${o.code}`} />
                        </PhotoCard>
                    ))}
                </div>
                <p className="mt-6 text-sm text-muted-dark">Offers depend on availability and season. We confirm the price when you call.</p>
            </Section>
        </SiteLayout>
    );
}
