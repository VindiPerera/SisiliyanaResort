import { Head, Link } from '@inertiajs/react';
import { CallAction, PhotoCard } from '@/Components/site/Cards';
import { ClosingBand } from '@/Components/site/ClosingBand';
import { PageHero } from '@/Components/site/PageHero';
import { Section } from '@/Components/site/Section';
import { ButtonLink } from '@/Components/ui/Button';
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
                        <PhotoCard key={w.name} image={w.photo} title={w.name}>
                            <p className="text-muted-dark">{w.text}</p>
                            <p className="font-extrabold">{price(w.price, 'per plate')}</p>
                            <CallAction label="Call about this package" />
                            <Link href={`/book/wedding?package=${w.id}`} className="text-center text-sm font-extrabold text-gold-light">Request online →</Link>
                        </PhotoCard>
                    ))}
                </div>
            </Section>
            <Section title="Ask about your date" intro="Send your preferred date and guest count. We reply with a quotation.">
                <ButtonLink href="/book/wedding" size="lg">Request your date online</ButtonLink>
            </Section>
            <ClosingBand title="Visit the hall" text="Call us to arrange a walk-through." />
        </SiteLayout>
    );
}
