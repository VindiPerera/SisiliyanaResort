import type { ReactNode } from 'react';
import { cn } from '@/lib/cn';

export function Skeleton({ className }: { className?: string }) {
    return (
        <div aria-hidden className={cn('relative overflow-hidden rounded-control bg-gold/15', className)}>
            <div className="absolute inset-0 animate-shimmer bg-linear-to-r from-transparent via-gold-light/40 to-transparent" />
        </div>
    );
}

const states = {
    empty: ['Nothing here yet', 'No bookings yet. Create one.'],
    unavailable: ['No availability', 'Sold out on these dates. Call us.'],
    error: ['Something failed', 'Try again.'],
    expired: ['Session expired', 'Please sign in again.'],
    forbidden: ['No permission', 'Ask a manager for access.'],
    missing: ['Page not found', 'The page you asked for is not here.'],
} as const;

export type StateKind = keyof typeof states;

export function StateBlock({ kind, children }: { kind: StateKind; children?: ReactNode }) {
    const [title, body] = states[kind];

    return (
        <div role={kind === 'error' ? 'alert' : 'status'} className="rounded-2xl border border-line-strong/60 p-6 text-center">
            <h3 className="font-display text-2xl font-bold">{title}</h3>
            <p className="mt-1 opacity-80">{body}</p>
            {children && <div className="mt-4 flex flex-wrap justify-center gap-3">{children}</div>}
        </div>
    );
}
