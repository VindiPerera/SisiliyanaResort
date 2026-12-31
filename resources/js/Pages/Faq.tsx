import { Head } from '@inertiajs/react';
import { ClosingBand } from '@/Components/site/ClosingBand';
import SiteLayout from '@/Layouts/SiteLayout';

export default function Faq({ faqs }: { faqs: { q: string; a: string }[] }) {
    return (
        <SiteLayout>
            <Head title="Questions and policies" />
            <div className="mx-auto max-w-4xl px-6 pt-12">
                <h1 className="mb-8 font-display text-5xl font-bold md:text-6xl">Questions and policies</h1>
                {faqs.map((f, i) => (
                    <details key={f.q} open={i === 0} className="mb-3 rounded-2xl border border-line p-5">
                        <summary className="cursor-pointer font-extrabold">{f.q}</summary>
                        <p className="mt-3 leading-relaxed text-muted-dark">{f.a}</p>
                    </details>
                ))}
            </div>
            <ClosingBand title="Still have a question?" text="One call is the fastest answer." />
        </SiteLayout>
    );
}
