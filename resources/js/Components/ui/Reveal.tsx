import { useEffect, useRef } from 'react';
import type { ReactNode } from 'react';
import { cn } from '@/lib/cn';

/** Sections rise on entering the view. CSS does it where supported; IntersectionObserver elsewhere. */
export function Reveal({ children, className }: { children: ReactNode; className?: string }) {
    const ref = useRef<HTMLElement>(null);

    useEffect(() => {
        const el = ref.current;
        if (!el || CSS.supports('animation-timeline: view()') || el.getBoundingClientRect().top < window.innerHeight) return;

        el.dataset.hidden = '';
        const observer = new IntersectionObserver(([entry]) => {
            if (entry.isIntersecting) {
                delete el.dataset.hidden;
                observer.disconnect();
            }
        });
        observer.observe(el);

        return () => observer.disconnect();
    }, []);

    return <section ref={ref} className={cn('reveal', className)}>{children}</section>;
}
