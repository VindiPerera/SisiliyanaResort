import { Head } from '@inertiajs/react';
import { useState } from 'react';
import { ClosingBand } from '@/Components/site/ClosingBand';
import { EnquiryForm } from '@/Components/site/EnquiryForm';
import { PageHero } from '@/Components/site/PageHero';
import { Section } from '@/Components/site/Section';
import { Pills } from '@/Components/ui/Pills';
import SiteLayout from '@/Layouts/SiteLayout';
import { photo, price } from '@/lib/content';
import type { Dish } from '@/lib/content';

export default function Restaurant({ menu }: { menu: Record<string, Dish[]> }) {
    const [category, setCategory] = useState(Object.keys(menu)[0]);

    return (
        <SiteLayout>
            <Head title="Restaurant" />
            <PageHero eyebrow="Dine" title="A table worth the drive" text="For resident guests, families and groups in Gonapola." callLabel="Call to reserve a table" image="food-fried-rice" />
            <Section title="From the menu" intro="Breakfast is served as a buffet, à la carte or English style. There is also a pool bar and outdoor seating.">
                <Pills label="Menu category" options={Object.keys(menu)} value={category} onChange={setCategory} />
                <ul className="mt-6 grid gap-x-8 md:grid-cols-2">
                    {menu[category].map((d) => (
                        <li key={d.name} className="flex justify-between gap-4 border-b border-dashed border-line py-4">
                            <div><div className="font-display text-2xl">{d.name}</div><div className="text-sm text-muted-dark">{d.text}</div></div>
                            <div className="text-sm font-extrabold whitespace-nowrap text-gold-light">{price(d.price)}</div>
                        </li>
                    ))}
                </ul>
            </Section>
            <Section title="Reserve a table">
                <div className="grid gap-8 lg:grid-cols-2">
                    <img src={photo('buffet')} alt="Buffet line" loading="lazy" className="h-full max-h-[26rem] w-full rounded-3xl object-cover" />
                    <EnquiryForm subject="Table reservation" fields={[
                        { name: 'name', label: 'Your name', required: true },
                        { name: 'date', label: 'Date', type: 'date', required: true },
                        { name: 'time', label: 'Time', options: ['12:00 pm', '1:00 pm', '7:00 pm', '8:00 pm', '9:00 pm'], required: true },
                        { name: 'party', label: 'Party size', type: 'number', required: true },
                    ]} />
                </div>
            </Section>
            <ClosingBand title="Hosting a gathering?" text="Ask about set menus for groups." />
        </SiteLayout>
    );
}
