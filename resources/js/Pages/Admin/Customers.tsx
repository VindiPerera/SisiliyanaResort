import { Link, router } from '@inertiajs/react';
import { DataTable, Panel } from '@/Components/portal/Blocks';
import { Input } from '@/Components/ui/Field';
import PortalLayout from '@/Layouts/PortalLayout';
import { lkr } from '@/lib/bookings';

type Item = { id: number; name: string; phone: string; email: string | null; visits: number; paid: number; owing: number };
type Props = { customers: { data: Item[]; total: number; prev_page_url: string | null; next_page_url: string | null }; search: string };

export default function Customers({ customers, search }: Props) {
    return (
        <PortalLayout title="Customers">
            <form className="max-w-sm" onSubmit={(e) => { e.preventDefault(); router.get('/admin/customers', { search: new FormData(e.currentTarget).get('q') as string }); }}>
                <Input label="Find by name, mobile or email (press Enter)" name="q" type="search" defaultValue={search} />
            </form>
            <Panel title={`${customers.total} found`}>
                <DataTable
                    columns={['Name', 'Mobile', 'Email', 'Visits', 'Paid', 'Owing']}
                    empty={<p className="text-sm text-muted-light">No customers yet. They are added with their first booking.</p>}
                    rows={customers.data.map((c) => [
                        <Link href={`/admin/customers/${c.id}`} className="font-extrabold text-gold-ink underline">{c.name}</Link>,
                        <a href={`tel:${c.phone}`}>{c.phone}</a>, c.email ?? '—', c.visits, lkr(c.paid), c.owing ? <b className="text-[#7a1f10]">{lkr(c.owing)}</b> : '—',
                    ])}
                />
                <div className="mt-3 flex gap-4 font-extrabold text-gold-ink">
                    {customers.prev_page_url && <Link href={customers.prev_page_url}>← Newer</Link>}
                    {customers.next_page_url && <Link href={customers.next_page_url}>Older →</Link>}
                </div>
            </Panel>
        </PortalLayout>
    );
}
