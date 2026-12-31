import { Head } from '@inertiajs/react';
import { ClosingBand } from '@/Components/site/ClosingBand';
import SiteLayout from '@/Layouts/SiteLayout';

export default function ComingSoon({ title }: { title: string }) {
    return (
        <SiteLayout>
            <Head title={title} />
            <ClosingBand title={title} text="This page is on the way. Call us in the meantime." />
        </SiteLayout>
    );
}
