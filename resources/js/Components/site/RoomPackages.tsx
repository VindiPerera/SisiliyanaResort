import { CallAction, PhotoCard } from '@/Components/site/Cards';
import { Section } from '@/Components/site/Section';
import { price } from '@/lib/content';
import type { Package } from '@/lib/content';

export function RoomPackages({ packages }: { packages: Package[] }) {
    if (!packages.length) return null;

    return (
        <Section eyebrow="Stay packages" title="Room packages">
            <div className="grid gap-6 md:grid-cols-3">
                {packages.map((p) => (
                    <PhotoCard key={p.id} image={p.photo} title={p.name} href={`/packages/${p.id}`}>
                        <p className="text-muted-dark">{p.text}</p>
                        {p.includes && <ul className="text-sm text-muted-dark">{Object.entries(p.includes).map(([k, v]) => <li key={k}>{v === '✓' ? `✓ ${k}` : `${k}: ${v}`}</li>)}</ul>}
                        <p className="font-extrabold">{price(p.price, p.unit)}</p>
                        <CallAction label="Call to book" />
                    </PhotoCard>
                ))}
            </div>
        </Section>
    );
}
