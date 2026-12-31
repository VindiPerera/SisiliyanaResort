import { Head } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { ClosingBand } from '@/Components/site/ClosingBand';
import { Pills } from '@/Components/ui/Pills';
import SiteLayout from '@/Layouts/SiteLayout';
import { photo } from '@/lib/content';
import type { Shot } from '@/lib/content';

export default function Gallery({ gallery }: { gallery: Shot[] }) {
    const [category, setCategory] = useState('All');
    const [open, setOpen] = useState<number | null>(null);
    const dialog = useRef<HTMLDialogElement>(null);
    const shots = gallery.filter((s) => category === 'All' || s.category === category);
    const move = (step: number) => setOpen((i) => (i === null ? i : (i + step + shots.length) % shots.length));

    // The native dialog traps focus, closes on Escape and returns focus afterwards.
    useEffect(() => {
        if (open !== null && !dialog.current?.open) dialog.current?.showModal();
    }, [open]);

    return (
        <SiteLayout>
            <Head title="Gallery" />
            <div className="mx-auto max-w-7xl px-6 pt-12">
                <h1 className="mb-6 font-display text-6xl font-bold">Gallery</h1>
                <Pills label="Photo category" options={['All', ...new Set(gallery.map((s) => s.category))]} value={category} onChange={setCategory} />
                <div className="mt-6 gap-4 sm:columns-2 lg:columns-3">
                    {shots.map((s, i) => (
                        <button key={s.photo} type="button" onClick={() => setOpen(i)} className="mb-4 block w-full cursor-zoom-in break-inside-avoid">
                            <img src={photo(s.photo)} alt={s.alt} loading="lazy" className="w-full rounded-2xl" />
                        </button>
                    ))}
                </div>
            </div>
            <dialog
                ref={dialog}
                aria-label="Photo viewer"
                onClose={() => setOpen(null)}
                onKeyDown={(e) => { if (e.key === 'ArrowRight') move(1); if (e.key === 'ArrowLeft') move(-1); }}
                className="m-auto max-w-[95vw] bg-transparent text-ivory backdrop:bg-night/95"
            >
                {open !== null && shots[open] && (
                    <figure className="flex animate-rise flex-col items-center gap-3">
                        <img src={photo(shots[open].photo)} alt={shots[open].alt} className="max-h-[78vh] rounded-2xl" />
                        <figcaption>{shots[open].alt}</figcaption>
                        <div className="flex gap-3">
                            {([['Previous', () => move(-1)], ['Close', () => dialog.current?.close()], ['Next', () => move(1)]] as const).map(([label, run]) => (
                                <button key={label} type="button" onClick={run} className="cursor-pointer rounded-pill border border-gold px-5 py-3 font-extrabold">{label}</button>
                            ))}
                        </div>
                    </figure>
                )}
            </dialog>
            <ClosingBand title="Like what you see?" text="Come and see it in person." />
        </SiteLayout>
    );
}
