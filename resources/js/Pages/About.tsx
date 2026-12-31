import { Head } from '@inertiajs/react';
import { ClosingBand } from '@/Components/site/ClosingBand';
import { PageHero } from '@/Components/site/PageHero';
import { Section } from '@/Components/site/Section';
import SiteLayout from '@/Layouts/SiteLayout';
import { photo } from '@/lib/content';
import type { Activity } from '@/lib/content';

export default function About({ facilities }: { facilities: Record<string, string[]>; activities: Activity[] }) {
    return (
        <SiteLayout>
            <Head title="About" />
            <PageHero eyebrow="About" title="Where life happens" text="A stone resort in Gonapola for stays, meals, day-outs and weddings." callLabel="Call us" image="entrance" />
            <Section title="Stone, water and green">
                <div className="grid items-center gap-8 lg:grid-cols-2">
                    <img src={photo('stone-path')} alt="Stone wall and walkway" loading="lazy" className="w-full rounded-3xl" />
                    <p className="text-lg leading-loose text-muted-dark">
                        Sisiliyana Stone Resort sits among coconut palms and trees in Gonapola, in the Kalutara district. Stone walls and garden paths lead from the rooms to the pool,
                        the restaurant and the banquet hall. Come for a night, a day by the water or the day you get married. Mount Lavinia is about 22 km away.
                    </p>
                </div>
            </Section>
            <Section title="Facilities">
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    {Object.entries(facilities).map(([group, items]) => (
                        <div key={group} className="rounded-2xl border border-line p-6">
                            <h3 className="mb-3 font-display text-2xl font-bold text-gold-light">{group}</h3>
                            <ul className="leading-8 text-muted-dark">{items.map((i) => <li key={i}>{i}</li>)}</ul>
                        </div>
                    ))}
                </div>
            </Section>
            <ClosingBand title="7.8K people follow us" text="92% recommend us on Facebook, from 64 reviews." />
        </SiteLayout>
    );
}
