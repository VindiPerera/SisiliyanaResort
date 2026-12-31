import { Head } from '@inertiajs/react';
import { CallAction, PhotoCard } from '@/Components/site/Cards';
import { ClosingBand } from '@/Components/site/ClosingBand';
import { EnquiryForm } from '@/Components/site/EnquiryForm';
import { PageHero } from '@/Components/site/PageHero';
import { Section } from '@/Components/site/Section';
import SiteLayout from '@/Layouts/SiteLayout';
import { price } from '@/lib/content';
import type { Wedding as Package } from '@/lib/content';

export default function Wedding({ weddings }: { weddings: Package[] }) {
    return (
        <SiteLayout>
            <Head title="Wedding hall" />
            <PageHero eyebrow="Wedding hall" title="Your forever starts in stone and gold" text="One team for your hall, menu, décor and rooms." callLabel="Call to check your date" image="wedding-hall" />
            <Section title="Wedding packages" intro="Tell us your guest count and we will prepare a quotation.">
                <div className="grid gap-6 md:grid-cols-3">
                    {weddings.map((w) => (
                        <PhotoCard key={w.name} image={w.photo} title={w.name} href={`/packages/${w.id}`}>
                            <p className="text-muted-dark">{w.text}</p>
                            <p className="font-extrabold">{price(w.price, 'per plate')}</p>
                            <CallAction label="Call about this package" />
                        </PhotoCard>
                    ))}
                </div>
            </Section>
            <Section title="Ask about your date">
                <EnquiryForm subject="Wedding enquiry" fields={[
                    { name: 'name', label: 'Your name', required: true },
                    { name: 'phone', label: 'Mobile', type: 'tel', required: true },
                    { name: 'date', label: 'Preferred date', type: 'date', required: true },
                    { name: 'guests', label: 'Guests', type: 'number', required: true },
                    { name: 'package', label: 'Package', options: [...weddings.map((w) => w.name), 'Not sure'] },
                    { name: 'function', label: 'Function', options: ['Wedding', 'Homecoming', 'Engagement', 'Other'] },
                    { name: 'notes', label: 'Notes', type: 'textarea' },
                ]} />
            </Section>
            <ClosingBand title="Visit the hall" text="Call us to arrange a walk-through." />
        </SiteLayout>
    );
}
