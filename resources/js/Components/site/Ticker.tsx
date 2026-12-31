import { useResort } from '@/lib/useResort';

export function Ticker() {
    const resort = useResort();
    const items = ['Rooms', 'Restaurant', 'Day-out packages', 'Wedding hall', `Call ${resort.phone}`];
    // Two identical halves, each repeated enough to outrun wide screens, so -50% loops cleanly.
    const half = [...items, ...items];

    return (
        <div aria-hidden className="overflow-hidden border-y border-line py-4 whitespace-nowrap">
            <div className="inline-flex animate-ticker font-display text-2xl font-medium text-gold italic">
                {[...half, ...half].map((item, i) => <span key={i} className="pr-10">{item} <span className="pl-10">✦</span></span>)}
            </div>
        </div>
    );
}
