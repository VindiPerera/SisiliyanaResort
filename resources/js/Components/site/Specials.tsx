import { CallAction, PhotoCard } from '@/Components/site/Cards';
import { Section } from '@/Components/site/Section';
import { price } from '@/lib/content';
import type { Package } from '@/lib/content';

const day = (date: string) => new Date(`${date}T00:00:00`).toLocaleDateString('en-GB', { day: 'numeric', month: 'long', year: 'numeric' });

export function Specials({ specials }: { specials: Package[] }) {
    if (!specials.length) return null;

    return (
        <Section eyebrow="Special packages" title="Something to celebrate">
            <div className="grid gap-6 md:grid-cols-3">
                {specials.map((s) => (
                    <PhotoCard key={s.id} image={s.photo} title={s.name}>
                        {s.event_date && <p className="font-extrabold text-gold">{[day(s.event_date), s.hours].filter(Boolean).join(' · ')}</p>}
                        <p className="text-muted-dark">{s.text}</p>
                        {s.includes && <ul className="text-sm text-muted-dark">{Object.entries(s.includes).map(([k, v]) => <li key={k}>{v === '✓' ? `✓ ${k}` : `${k}: ${v}`}</li>)}</ul>}
                        <p className="font-extrabold">{price(s.price, s.unit)}</p>
                        <CallAction label="Call to book" />
                    </PhotoCard>
                ))}
            </div>
        </Section>
    );
}
