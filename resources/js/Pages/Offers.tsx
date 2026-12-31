import { Head } from '@inertiajs/react';
import { ClosingBand } from '@/Components/site/ClosingBand';
import { PageHero } from '@/Components/site/PageHero';
import { Specials } from '@/Components/site/Specials';
import SiteLayout from '@/Layouts/SiteLayout';
import type { Package } from '@/lib/content';

export default function Offers({ specials }: { specials: Package[] }) {
    return (
        <SiteLayout>
            <Head title="Special packages and offers" />
            <PageHero eyebrow="Offers" title="More reasons to come now" text="Special days and seasonal packages at Sisiliyana." callLabel="Call to ask about offers" image="garden-walk" />
            <Specials specials={specials} />
            <ClosingBand title={specials.length ? 'Want to join us?' : 'No special packages just now'} text="Call us and ask what is coming up." />
        </SiteLayout>
    );
}
