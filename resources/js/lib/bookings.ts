export type Row = { id: number; reference: string; type: string; status: string; name: string; phone: string; guests: number; total: number | null; time: string | null; date: string; end_date: string | null; item: string | null };

export const typeLabels: Record<string, string> = { room: 'Room', dayout: 'Day-out', wedding: 'Wedding', table: 'Table' };

export const money = (amount: number | null) => (amount === null ? 'To be confirmed' : `LKR ${amount.toLocaleString('en-LK')}`);

/** Today in the guest's own time zone, for date field minimums. */
export const today = () => new Date().toLocaleDateString('en-CA');
