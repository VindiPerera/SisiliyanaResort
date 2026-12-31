import { ButtonLink } from '@/Components/ui/Button';
import { useResort } from '@/lib/useResort';

/** Sticky on every public page: full width on mobile, bottom right on larger screens. */
export function CallBar() {
    const resort = useResort();

    return (
        <div className="pointer-events-none fixed inset-x-0 bottom-0 z-40 flex gap-2.5 border-t border-line bg-night/95 p-3 pb-[max(.75rem,env(safe-area-inset-bottom))] md:justify-end md:border-0 md:bg-transparent md:px-5 md:pb-4">
            <ButtonLink href={resort.whatsapp} variant="outline" className="pointer-events-auto bg-ink text-gold-light!">WhatsApp</ButtonLink>
            <ButtonLink href={resort.tel} pulse className="pointer-events-auto flex-1 md:flex-none">Call {resort.phone}</ButtonLink>
        </div>
    );
}
