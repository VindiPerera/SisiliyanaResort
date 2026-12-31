import { Head } from '@inertiajs/react';
import { EnquiryForm } from '@/Components/site/EnquiryForm';
import { Map } from '@/Components/site/Map';
import { ButtonLink } from '@/Components/ui/Button';
import SiteLayout from '@/Layouts/SiteLayout';
import { useResort } from '@/lib/useResort';

export default function Contact() {
    const resort = useResort();

    return (
        <SiteLayout>
            <Head title="Contact" />
            <div className="mx-auto max-w-7xl px-6 pt-12 pb-20">
                <h1 className="font-display text-5xl font-bold md:text-6xl">Call us. We answer 24 hours.</h1>
                <ButtonLink href={resort.tel} size="lg" pulse className="mt-6 text-3xl">{resort.phone}</ButtonLink>
                <div className="mt-10 grid gap-10 lg:grid-cols-2">
                    <dl className="space-y-2 text-muted-dark">
                        <dt className="font-extrabold text-ivory">Address</dt><dd>{resort.address}</dd>
                        <dt className="pt-3 font-extrabold text-ivory">Email</dt><dd><a href={`mailto:${resort.email}`} className="text-gold-light">{resort.email}</a></dd>
                        <dt className="pt-3 font-extrabold text-ivory">WhatsApp</dt><dd><a href={resort.whatsapp} className="text-gold-light">+94 71 884 2278</a></dd>
                    </dl>
                    <EnquiryForm subject="Website enquiry" fields={[
                        { name: 'name', label: 'Your name', required: true },
                        { name: 'about', label: 'About', options: ['Room', 'Restaurant', 'Day-out', 'Wedding'] },
                        { name: 'message', label: 'Message', type: 'textarea', required: true },
                    ]} />
                </div>
                <Map className="mt-10 h-[28rem]" />
            </div>
        </SiteLayout>
    );
}
