import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button } from '@/Components/ui/Button';
import { Input } from '@/Components/ui/Field';

export default function Login() {
    const form = useForm({ email: '', password: '' });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/admin/login', { onFinish: () => form.reset('password') });
    };

    return (
        <main className="flex min-h-screen items-center justify-center px-6">
            <Head title="Staff sign in" />
            <form onSubmit={submit} className="flex w-full max-w-sm flex-col gap-4 rounded-card bg-ivory p-8 text-ink">
                <img src="/images/logo.png" alt="Sisiliyana logo" className="mx-auto size-20 rounded-full" />
                <h1 className="text-center font-display text-4xl font-bold">Staff sign in</h1>
                <Input label="Email" type="email" required autoComplete="username" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} error={form.errors.email} />
                <Input label="Password" type="password" required autoComplete="current-password" value={form.data.password} onChange={(e) => form.setData('password', e.target.value)} error={form.errors.password} />
                <Button type="submit" variant="dark" disabled={form.processing}>Sign in</Button>
            </form>
        </main>
    );
}
