import { Head, Link } from '@inertiajs/react';
import { CallAction, PhotoCard } from '@/Components/site/Cards';
import { ClosingBand } from '@/Components/site/ClosingBand';
import { PageHero } from '@/Components/site/PageHero';
import { Section } from '@/Components/site/Section';
import SiteLayout from '@/Layouts/SiteLayout';
import { photo, price } from '@/lib/content';
import type { Activity, Dayout } from '@/lib/content';

export default function DayOut({ dayouts, activities }: { dayouts: Dayout[]; activities: Activity[] }) {
    return (
        <SiteLayout>
            <Head title="Day-out packages" />
            <PageHero eyebrow="Day-out packages" title="One day. A full escape." text="Food, pool and space to relax, with no need to stay the night." callLabel="Call to book your day" image="pool" />
            <Section>
                <div className="grid gap-6 md:grid-cols-3">
                    {dayouts.map((d) => (
                        <PhotoCard key={d.name} image={d.photo} title={d.name}>
                            <p className="text-muted-dark">{d.hours} · {d.text}</p>
                            <p className="font-extrabold">{price(d.price, d.unit)}</p>
                            <CallAction label="Call to book" />
                            <Link href={`/book/day-out?package=${d.id}`} className="text-center text-sm font-extrabold text-gold-light">Book online →</Link>
                        </PhotoCard>
                    ))}
                </div>
            </Section>
            <Section title="Compare packages">
                <div className="overflow-x-auto">
                    <table className="w-full min-w-xl text-left text-sm">
                        <thead><tr className="border-b border-line">
                            <th scope="col" className="p-3">Included</th>
                            {dayouts.map((d) => <th key={d.name} scope="col" className="p-3">{d.name}</th>)}
                        </tr></thead>
                        <tbody>
                            {Object.keys(dayouts[0].includes).map((item) => (
                                <tr key={item} className="border-b border-line">
                                    <th scope="row" className="p-3 font-semibold">{item}</th>
                                    {dayouts.map((d) => <td key={d.name} className="p-3">{d.includes[item]}</td>)}
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </Section>
            <Section title="Things to do" intro="Ask which activities are included and which are extra.">
                <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
                    {activities.map((a) => (
                        <figure key={a.name} className="lift overflow-hidden rounded-2xl border border-line bg-surface">
                            <img src={photo(a.photo)} alt={a.name} loading="lazy" className="aspect-square w-full object-cover" />
                            <figcaption className="p-3 font-display text-2xl font-bold text-gold-light">{a.name}</figcaption>
                        </figure>
                    ))}
                </div>
            </Section>
            <ClosingBand title="Coming with 20 or more?" text="Call for a group quotation." />
        </SiteLayout>
    );
}
