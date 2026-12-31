import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Panel } from '@/Components/portal/Blocks';
import { Button } from '@/Components/ui/Button';
import { Input } from '@/Components/ui/Field';
import PortalLayout from '@/Layouts/PortalLayout';

export default function Password() {
    const form = useForm({ current_password: '', password: '', password_confirmation: '' });
    const field = (name: keyof typeof form.data) => ({ type: 'password', required: true, value: form.data[name], onChange: (e: { target: { value: string } }) => form.setData(name, e.target.value), error: form.errors[name] });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.put('/admin/password', { onSuccess: () => form.reset() });
    };

    return (
        <PortalLayout title="Change password">
            <Panel>
                <form onSubmit={submit} className="flex max-w-sm flex-col gap-4">
                    <Input label="Current password" autoComplete="current-password" {...field('current_password')} />
                    <Input label="New password (10 characters or more)" autoComplete="new-password" {...field('password')} />
                    <Input label="New password again" autoComplete="new-password" {...field('password_confirmation')} />
                    <Button type="submit" variant="portal" disabled={form.processing}>Change password</Button>
                </form>
            </Panel>
        </PortalLayout>
    );
}
