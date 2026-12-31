import type { ReactNode } from 'react';
import { Reveal } from '@/Components/ui/Reveal';
import { cn } from '@/lib/cn';

export function Section({ eyebrow, title, intro, children, className }: { eyebrow?: string; title?: string; intro?: string; children: ReactNode; className?: string }) {
    return (
        <Reveal className={cn('mx-auto w-full max-w-7xl px-6 pt-20', className)}>
            {eyebrow && <div className="text-[13px] font-extrabold tracking-[.2em] text-gold uppercase">{eyebrow}</div>}
            {title && <h2 className="mt-2 font-display text-4xl leading-tight font-bold md:text-5xl">{title}</h2>}
            {intro && <p className="mt-3 max-w-2xl leading-relaxed text-muted-dark">{intro}</p>}
            <div className="mt-8">{children}</div>
        </Reveal>
    );
}
