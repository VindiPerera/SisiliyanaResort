import { ButtonLink } from '@/Components/ui/Button';
import { Reveal } from '@/Components/ui/Reveal';
import { useResort } from '@/lib/useResort';

export function ClosingBand({ title, text }: { title: string; text: string }) {
    const resort = useResort();

    return (
        <Reveal className="mx-auto w-full max-w-7xl px-6 py-20">
            <div className="rounded-3xl border border-line-strong bg-surface px-6 py-12 text-center">
                <h2 className="font-display text-4xl font-bold md:text-5xl">{title}</h2>
                <p className="mt-3 mb-6 text-muted-dark">{text}</p>
                <ButtonLink href={resort.tel} size="lg">Call {resort.phone}</ButtonLink>
            </div>
        </Reveal>
    );
}
