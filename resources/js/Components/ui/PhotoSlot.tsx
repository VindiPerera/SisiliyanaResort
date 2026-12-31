import { cn } from '@/lib/cn';

/** Shows the uploaded photo, or the design's tinted box with its label until one exists. */
export function PhotoSlot({ label, src, className }: { label: string; src?: string | null; className?: string }) {
    return src ? (
        <img src={src} alt={label} loading="lazy" className={cn('rounded-2xl object-cover', className)} />
    ) : (
        <div className={cn('flex items-end rounded-2xl bg-linear-to-br from-[#3d3013] to-surface p-3 text-sm text-muted-dark', className)}>{label}</div>
    );
}
