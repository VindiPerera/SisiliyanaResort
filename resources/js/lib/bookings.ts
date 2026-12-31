import { router } from '@inertiajs/react';

export type Row = { id: number; reference: string; type: string; status: string; name: string; phone: string; guests: number; total: number | null; time: string | null; date: string; end_date: string | null; item: string | null };

export const typeLabels: Record<string, string> = { room: 'Room', dayout: 'Day-out', pool: 'Pool', wedding: 'Wedding', table: 'Table' };

/** For billing, where an empty figure is a dash and a discount is negative. */
export const lkr = (amount: number | null) => (amount === null ? '—' : `LKR ${amount.toLocaleString('en-LK')}`);

/** Money entries are never deleted; voiding asks why. */
export const voidEntry = (url: string, what: string) => {
    const reason = window.prompt(`Why void ${what}? This cannot be undone.`)?.trim();
    if (reason) router.post(url, { reason }, { preserveScroll: true });
};

export const money = (amount: number | null) => (amount === null ? 'To be confirmed' : `LKR ${amount.toLocaleString('en-LK')}`);

/** Today in the guest's own time zone, for date field minimums. */
export const today = () => new Date().toLocaleDateString('en-CA');
