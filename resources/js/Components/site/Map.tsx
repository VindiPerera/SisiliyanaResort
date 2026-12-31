import { cn } from '@/lib/cn';

const query = encodeURIComponent('Sisiliyana Stone Resort, Gonapola, Sri Lanka');

export function Map({ className }: { className?: string }) {
    return (
        <div className={cn('flex flex-col gap-3', className)}>
            <iframe title="Map to Sisiliyana Stone Resort" src={`https://www.google.com/maps?q=${query}&output=embed`} loading="lazy" className="min-h-80 w-full flex-1 rounded-3xl border-0" />
            <a href={`https://www.google.com/maps/dir/?api=1&destination=${query}`} target="_blank" rel="noreferrer" className="font-extrabold text-gold-light">Get directions →</a>
        </div>
    );
}
