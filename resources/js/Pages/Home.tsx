import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { CallAction, PhotoCard } from '@/Components/site/Cards';
import { ClosingBand } from '@/Components/site/ClosingBand';
import { Hero } from '@/Components/site/Hero';
import { Map } from '@/Components/site/Map';
import { Section } from '@/Components/site/Section';
import { Specials } from '@/Components/site/Specials';
import { Ticker } from '@/Components/site/Ticker';
import { Button, ButtonLink } from '@/Components/ui/Button';
import { Input, Select } from '@/Components/ui/Field';
import SiteLayout from '@/Layouts/SiteLayout';
import { photo, price } from '@/lib/content';
import type { Dayout, Package } from '@/lib/content';
import { track } from '@/lib/trackClicks';
import { useResort } from '@/lib/useResort';
import { openWhatsApp } from '@/lib/whatsapp';

function QuickCheck() {
    const resort = useResort();
    const [want, setWant] = useState('Book a room');
    const [date, setDate] = useState('');
    const [guests, setGuests] = useState('2');

    const submit = (e: FormEvent) => {
        e.preventDefault();
        track('whatsapp');
        openWhatsApp(resort.whatsapp, [`I want to: ${want}`, `Date: ${date}`, `Guests: ${guests}`]);
    };

    return (
        <form onSubmit={submit} className="relative z-10 mx-auto -mt-16 grid max-w-6xl items-end gap-4 rounded-card bg-ivory p-6 text-ink shadow-2xl max-xl:mx-4 sm:grid-cols-2 lg:grid-cols-4">
            <Select label="I want to" value={want} onChange={(e) => setWant(e.target.value)}>
                {['Book a room', 'Visit for a day-out', 'Reserve a table', 'Plan a wedding'].map((o) => <option key={o}>{o}</option>)}
            </Select>
            <Input label="Date" type="date" required value={date} onChange={(e) => setDate(e.target.value)} />
            <Input label="Guests" type="number" min={1} required value={guests} onChange={(e) => setGuests(e.target.value)} />
            <Button type="submit" variant="dark" className="h-12 rounded-control!">Ask on WhatsApp</Button>
        </form>
    );
}

function Split({ eyebrow, title, text, image, flip, children }: { eyebrow: string; title: string; text: string; image: string; flip?: boolean; children: React.ReactNode }) {
    return (
        <Section>
            <div className={`flex flex-col items-center gap-10 ${flip ? 'lg:flex-row-reverse' : 'lg:flex-row'}`}>
                <img src={photo(image)} alt={title} loading="lazy" className={`aspect-4/3 w-full flex-[1.3] object-cover ${flip ? 'rounded-[1rem_8rem_1rem_8rem]' : 'rounded-[8rem_8rem_1rem_1rem]'}`} />
                <div className="flex-1">
                    <div className="text-[13px] font-extrabold tracking-[.2em] text-gold uppercase">{eyebrow}</div>
                    <h2 className="my-3 font-display text-5xl leading-tight font-bold">{title}</h2>
                    <p className="text-[17px] leading-relaxed text-muted-dark">{text}</p>
                    <div className="mt-7 flex flex-wrap items-center gap-4">{children}</div>
                </div>
            </div>
        </Section>
    );
}

export default function Home({ dayouts, specials }: { dayouts: Dayout[]; specials: Package[] }) {
    const resort = useResort();

    return (
        <SiteLayout>
            <Head><meta name="description" content="Rooms, restaurant, pool day-outs and a wedding hall at Sisiliyana Stone Resort, Gonapola." /></Head>
            <Hero
                centered
                eyebrow={<span className="font-sinhala text-3xl tracking-normal">{resort.sinhala_name}</span>}
                title={<>Where life <em className="font-medium text-gold-light">happens</em></>}
                text="Stay, dine, spend the day or celebrate your wedding at our stone resort in Gonapola."
                callLabel={`Call now: ${resort.phone}`}
                photoLabel="Entrance to Sisiliyana Stone Resort"
                src={photo('entrance')}
                note="Open 24 hours · 92% recommend on Facebook (64 reviews)"
            />
            <QuickCheck />
            <div className="mt-16"><Ticker /></div>
            <Specials specials={specials} />

            <Split eyebrow="Stay" title="Rooms made for slow mornings" text="Air-conditioned rooms and suites in stone, surrounded by greenery." image="rooms-exterior">
                <ButtonLink href={resort.tel}>Call to book a room</ButtonLink>
                <Link href="/rooms" className="font-extrabold text-gold-light">View rooms →</Link>
            </Split>

            <Split flip eyebrow="Dine" title="A table worth the drive" text="Sri Lankan, Chinese and Western favourites for resident guests, families and groups." image="food-fried-rice">
                <ButtonLink href={resort.tel}>Call to reserve a table</ButtonLink>
                <Link href="/restaurant" className="font-extrabold text-gold-light">See the menu →</Link>
            </Split>

            <Section eyebrow="Day-out packages" title="One day. A full escape.">
                <div className="grid gap-6 md:grid-cols-3">
                    {dayouts.map((d) => (
                        <PhotoCard key={d.name} image={d.photo} title={d.name} href={`/packages/${d.id}`}>
                            <p className="text-muted-dark">{d.text}</p>
                            <p className="font-extrabold">{price(d.price, d.unit)}</p>
                            <CallAction label="Call to book" />
                        </PhotoCard>
                    ))}
                </div>
                <p className="mt-6 text-center"><Link href="/day-out" className="font-extrabold text-gold-light">Compare all packages →</Link></p>
            </Section>

            <Split eyebrow="Wedding hall" title="Your forever starts in stone and gold" text="Hall, menus, décor and rooms for the couple, planned with one team. Dates fill up, so ask early." image="wedding-hall">
                <ButtonLink href={resort.tel} pulse>Call to check your date</ButtonLink>
                <ButtonLink href="/wedding-hall" variant="outline">Wedding packages</ButtonLink>
            </Split>

            <Section title="Moments at Sisiliyana">
                <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
                    {['pool', 'stone-path', 'quad-bike', 'elephant-statue'].map((n) => <img key={n} src={photo(n)} alt={n.replace('-', ' ')} loading="lazy" className="lift aspect-3/4 w-full rounded-2xl object-cover" />)}
                </div>
                <p className="mt-5"><Link href="/gallery" className="font-extrabold text-gold-light">Open gallery →</Link></p>
            </Section>

            <Section title="Find us"><Map className="h-[26rem]" /></Section>
            <ClosingBand title="Talk to us now" text="One call to check dates, prices and directions." />
        </SiteLayout>
    );
}
