import { Head } from '@inertiajs/react';
import { ButtonLink } from '@/Components/ui/Button';
import { StateBlock } from '@/Components/ui/States';
import type { StateKind } from '@/Components/ui/States';
import { useResort } from '@/lib/useResort';

const kinds: Record<number, StateKind> = { 403: 'forbidden', 404: 'missing', 419: 'expired' };

export default function Error({ status }: { status: number }) {
    const resort = useResort();

    return (
        <main className="mx-auto flex min-h-screen max-w-lg flex-col justify-center px-6">
            <Head title={`Error ${status}`} />
            <StateBlock kind={kinds[status] ?? 'error'}>
                <ButtonLink href="/">Go to home</ButtonLink>
                <ButtonLink href={resort.tel} variant="outline">Call {resort.phone}</ButtonLink>
            </StateBlock>
        </main>
    );
}
