import { router } from '@inertiajs/react';
import { Input } from '@/Components/ui/Field';

export function DateRange({ url, from, to }: { url: string; from: string; to: string }) {
    const go = (change: { from?: string; to?: string }) => router.get(url, { from, to, ...change }, { preserveState: true });

    return (
        <div className="grid max-w-md grid-cols-2 gap-3">
            <Input label="From" type="date" value={from} onChange={(e) => go({ from: e.target.value })} />
            <Input label="To" type="date" value={to} onChange={(e) => go({ to: e.target.value })} />
        </div>
    );
}
