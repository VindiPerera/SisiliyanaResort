import { Head } from '@inertiajs/react';
import { ClosingBand } from '@/Components/site/ClosingBand';
import { Hero } from '@/Components/site/Hero';
import { Ticker } from '@/Components/site/Ticker';
import SiteLayout from '@/Layouts/SiteLayout';
import { useResort } from '@/lib/useResort';

// Hero, ticker and closing band only. The rest of screen W01 is built in Phase 2.
export default function Home() {
    const resort = useResort();

    return (
        <SiteLayout>
            <Head />
            <Hero
                centered
                eyebrow={<span className="font-sinhala text-3xl tracking-normal">{resort.sinhala_name}</span>}
                title={<>Where life <em className="font-medium text-gold-light">happens</em></>}
                text="Stay, dine, spend the day or celebrate your wedding at our stone resort in Gonapola."
                callLabel={`Call now: ${resort.phone}`}
                photoLabel="Hero photo: resort at golden hour"
                note="Open 24 hours · 92% recommend on Facebook (64 reviews)"
            />
            <Ticker />
            <ClosingBand title="Talk to us now" text="One call to check dates, prices and directions." />
        </SiteLayout>
    );
}
