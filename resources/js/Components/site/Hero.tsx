import type { ReactNode } from 'react';
import { ButtonLink } from '@/Components/ui/Button';
import { useResort } from '@/lib/useResort';

type Props = { eyebrow?: ReactNode; title: ReactNode; text: string; callLabel: string; photoLabel: string; src?: string; note?: string; centered?: boolean };

export function Hero({ eyebrow, title, text, callLabel, photoLabel, src, note, centered }: Props) {
    const resort = useResort();

    return (
        <section className={`relative flex min-h-[34rem] overflow-hidden ${centered ? 'items-center justify-center text-center md:min-h-[47rem]' : 'items-end'}`}>
            {src ? (
                <img src={src} alt={photoLabel} className="absolute inset-0 size-full animate-zoom object-cover" />
            ) : (
                <div className="absolute inset-0 animate-zoom bg-[radial-gradient(circle_at_70%_25%,#4a3a14,#1b1509_55%,#0b0906)]">
                    <span className="p-3 text-sm text-muted-dark">{photoLabel}</span>
                </div>
            )}
            <div className="absolute inset-0 bg-linear-to-b from-night/35 via-night/60 to-night" />
            <div className={`relative w-full max-w-7xl px-6 py-16 ${centered ? 'max-w-5xl' : 'mx-auto'}`}>
                {eyebrow && <div className="animate-rise text-[13px] font-extrabold tracking-[.2em] text-gold-light uppercase">{eyebrow}</div>}
                <h1 className="my-3 animate-rise font-display text-[clamp(3rem,8vw,7rem)] leading-none font-bold [animation-delay:.15s]">{title}</h1>
                <p className={`mt-5 mb-8 max-w-xl animate-rise text-lg leading-relaxed text-[#e8dfc8] [animation-delay:.3s] ${centered ? 'mx-auto' : ''}`}>{text}</p>
                <div className={`flex animate-rise flex-wrap gap-4 [animation-delay:.45s] ${centered ? 'justify-center' : ''}`}>
                    <ButtonLink href={resort.tel} size="lg" pulse>{callLabel}</ButtonLink>
                    <ButtonLink href={resort.whatsapp} size="lg" variant="outline">WhatsApp us</ButtonLink>
                </div>
                {note && <p className="mt-5 text-sm text-muted-dark">{note}</p>}
            </div>
        </section>
    );
}
