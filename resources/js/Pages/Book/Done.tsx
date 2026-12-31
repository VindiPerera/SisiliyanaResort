import { Head } from '@inertiajs/react';
import { ButtonLink } from '@/Components/ui/Button';
import SiteLayout from '@/Layouts/SiteLayout';
import { money, typeLabels } from '@/lib/bookings';
import { useResort } from '@/lib/useResort';

type Booking = { reference: string; type: string; name: string; guests: number; date: string; end_date: string | null; time: string | null; total: number | null; item: string | null };

export default function Done({ booking }: { booking: Booking }) {
    const resort = useResort();
    const rows = [
        ['Booking', [typeLabels[booking.type], booking.item].filter(Boolean).join(' · ')],
        ['Date', [booking.date, booking.end_date && `to ${booking.end_date}`, booking.time].filter(Boolean).join(' ')],
        ['Guests', booking.guests],
        ['Total', money(booking.total)],
    ];

    return (
        <SiteLayout>
            <Head title="Request received" />
            <div className="mx-auto max-w-lg px-6 py-16 text-center">
                <h1 className="font-display text-5xl font-bold">Request received</h1>
                <p className="mt-3 text-muted-dark">Thank you, {booking.name}. We will call you to confirm.</p>
                <div className="my-8 rounded-card bg-ivory p-6 text-ink">
                    <div className="text-xs font-extrabold">BOOKING REFERENCE</div>
                    <div className="font-display text-4xl font-bold">{booking.reference}</div>
                    <dl className="mt-4 text-left text-sm">
                        {rows.map(([k, v]) => <div key={k} className="flex justify-between gap-4 border-t border-[#d9caa0] py-2"><dt>{k}</dt><dd className="font-extrabold">{v}</dd></div>)}
                    </dl>
                </div>
                <div className="flex flex-wrap justify-center gap-3">
                    <ButtonLink href={resort.tel}>Call {resort.phone}</ButtonLink>
                    <ButtonLink href={`${resort.whatsapp}?text=${encodeURIComponent(`My booking reference is ${booking.reference}`)}`} variant="outline">WhatsApp us</ButtonLink>
                </div>
            </div>
        </SiteLayout>
    );
}
