import { Link, router, usePage } from '@inertiajs/react';
import { DataTable, Panel } from '@/Components/portal/Blocks';
import { ButtonLink } from '@/Components/ui/Button';
import { FormError } from '@/Components/ui/FormError';
import { StateBlock } from '@/Components/ui/States';
import PortalLayout from '@/Layouts/PortalLayout';
import { money } from '@/lib/bookings';
import { fallbackPhoto } from '@/lib/content';
import type { Package } from '@/lib/content';

type Item = Package & { kind: string; is_published: boolean };

export default function Packages({ packages }: { packages: Item[] }) {
    const { errors } = usePage().props;

    return (
        <PortalLayout title="Manage packages" action={<ButtonLink href="/admin/packages/create" variant="portal">Add package</ButtonLink>}>
            <FormError errors={errors as Record<string, string>} />
            {([['room', 'Room packages'], ['dayout', 'Day-out packages'], ['pool', 'Pool rates (by the hour)'], ['wedding', 'Wedding hall packages'], ['special', 'Special packages']] as const).map(([kind, title]) => (
                <Panel key={kind} title={title}>
                    <DataTable columns={['Photo', 'Name', 'Price', 'Date', 'On website', '']} empty={<StateBlock kind="empty" />} rows={packages.filter((p) => p.kind === kind).map((p) => [
                        <img src={p.photo ?? fallbackPhoto} alt="" className="h-14 w-20 rounded-lg object-cover" />,
                        p.name,
                        p.price === null ? 'Not set' : `${money(p.price)} ${p.unit}`,
                        p.event_date ?? '—',
                        p.is_published ? 'Yes' : 'Hidden',
                        <span className="flex gap-4 font-extrabold">
                            <Link href={`/admin/packages/${p.id}/edit`} className="text-gold-ink underline">Edit</Link>
                            <button type="button" className="cursor-pointer text-[#7a1f10]" onClick={() => window.confirm(`Delete ${p.name}?`) && router.delete(`/admin/packages/${p.id}`)}>Delete</button>
                        </span>,
                    ])} />
                </Panel>
            ))}
        </PortalLayout>
    );
}
