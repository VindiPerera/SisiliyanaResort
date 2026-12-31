import { Head } from '@inertiajs/react';
import { Button } from '@/Components/ui/Button';
import { PhotoSlot } from '@/Components/ui/PhotoSlot';
import BookingLayout from '@/Layouts/BookingLayout';

export default function Booking() {
    const summary = (
        <dl className="flex flex-col gap-3">
            {[['Room', 'Deluxe double'], ['Dates', '[in] to [out]'], ['Total', 'LKR [total]']].map(([k, v]) => (
                <div key={k} className="flex justify-between gap-3"><dt className="text-muted-dark">{k}</dt><dd className="font-extrabold">{v}</dd></div>
            ))}
        </dl>
    );

    return (
        <BookingLayout step={1} title="Choose your room" intro="Layout preview." summary={summary}>
            <Head title="Booking layout" />
            <div className="flex flex-wrap items-center gap-4 rounded-2xl border border-[#d9caa0] bg-white p-3.5">
                <PhotoSlot label="Room photo" className="aspect-4/3 w-40" />
                <div className="flex-1"><b className="text-lg">Deluxe double · Room only</b><div className="text-sm text-muted-light">Free cancellation</div></div>
                <div className="text-right"><b>LKR [rate]</b><br /><Button variant="dark">Select</Button></div>
            </div>
        </BookingLayout>
    );
}
