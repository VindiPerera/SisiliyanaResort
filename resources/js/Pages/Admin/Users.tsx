import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { DataTable, Panel } from '@/Components/portal/Blocks';
import { Button } from '@/Components/ui/Button';
import { Input, Select } from '@/Components/ui/Field';
import { FormError } from '@/Components/ui/FormError';
import PortalLayout from '@/Layouts/PortalLayout';

type Staff = { id: number; name: string; email: string; role: string; is_active: boolean };

const label = (role: string) => role.replace('_', ' ');

function StaffForm({ user, roles, done }: { user: Staff | null; roles: string[]; done: () => void }) {
    const form = useForm({ name: user?.name ?? '', email: user?.email ?? '', role: user?.role ?? 'front_office', password: '', is_active: user?.is_active ?? true });
    const field = (name: 'name' | 'email' | 'role' | 'password') => ({ value: form.data[name], onChange: (e: { target: { value: string } }) => form.setData(name, e.target.value), error: form.errors[name] });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        const options = { preserveScroll: true, onSuccess: () => { form.reset(); done(); } };
        if (user) form.put(`/admin/users/${user.id}`, options);
        else form.post('/admin/users', options);
    };

    return (
        <form onSubmit={submit} className="grid max-w-3xl items-start gap-3 sm:grid-cols-2">
            <div className="sm:col-span-2"><FormError errors={form.errors} /></div>
            <Input label="Name" required {...field('name')} />
            <Input label="Email (used to sign in)" type="email" required {...field('email')} />
            <Select label="Role" {...field('role')}>{roles.map((r) => <option key={r} value={r}>{label(r)}</option>)}</Select>
            <Input label={user ? 'New password (empty keeps the old one)' : 'Password (10 characters or more)'} type="password" autoComplete="new-password" required={!user} {...field('password')} />
            <label className="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" checked={form.data.is_active} onChange={(e) => form.setData('is_active', e.target.checked)} />Can sign in</label>
            <Button type="submit" variant="portal" disabled={form.processing}>{user ? 'Save' : 'Add staff member'}</Button>
        </form>
    );
}

export default function Users({ users, roles }: { users: Staff[]; roles: string[] }) {
    const [editing, setEditing] = useState<Staff | null>(null);

    return (
        <PortalLayout title="Staff accounts">
            <Panel>
                <DataTable columns={['Name', 'Email', 'Role', 'Access', '']} rows={users.map((u) => [
                    u.name, u.email, <span className="capitalize">{label(u.role)}</span>, u.is_active ? 'Active' : 'Switched off',
                    <button type="button" className="cursor-pointer font-extrabold text-gold-ink underline" onClick={() => setEditing(u)}>Edit</button>,
                ])} />
            </Panel>
            <Panel title={editing ? `Edit ${editing.name}` : 'Add staff member'}>
                <StaffForm key={editing?.id ?? 'new'} user={editing} roles={roles} done={() => setEditing(null)} />
                {editing && <button type="button" className="mt-3 cursor-pointer text-sm font-extrabold text-gold-ink underline" onClick={() => setEditing(null)}>Cancel</button>}
            </Panel>
        </PortalLayout>
    );
}
