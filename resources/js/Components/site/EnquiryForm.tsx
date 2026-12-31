import { useState } from 'react';
import type { FormEvent } from 'react';
import { Button, ButtonLink } from '@/Components/ui/Button';
import { Input, Select, Textarea } from '@/Components/ui/Field';
import { track } from '@/lib/trackClicks';
import { useResort } from '@/lib/useResort';
import { openWhatsApp } from '@/lib/whatsapp';

export type FieldSpec = { name: string; label: string; type?: 'text' | 'tel' | 'date' | 'number' | 'textarea'; options?: string[]; required?: boolean };

/** Sends the enquiry as a WhatsApp message, so it reaches staff today. The portal inbox comes later. */
export function EnquiryForm({ subject, fields }: { subject: string; fields: FieldSpec[] }) {
    const resort = useResort();
    const [values, setValues] = useState<Record<string, string>>({});

    const submit = (event: FormEvent) => {
        event.preventDefault();
        track('whatsapp');
        openWhatsApp(resort.whatsapp, [subject, ...fields.map((f) => Boolean(values[f.name]) && `${f.label}: ${values[f.name]}`)]);
    };

    return (
        <form onSubmit={submit} className="grid gap-4 rounded-card bg-ivory p-6 text-ink sm:grid-cols-2">
            {fields.map((f) => {
                const common = {
                    label: f.label,
                    required: f.required,
                    value: values[f.name] ?? '',
                    onChange: (e: { target: { value: string } }) => setValues((v) => ({ ...v, [f.name]: e.target.value })),
                };

                if (f.type === 'textarea') return <div key={f.name} className="sm:col-span-2"><Textarea {...common} /></div>;
                if (f.options) return <Select key={f.name} {...common}><option value="">Choose</option>{f.options.map((o) => <option key={o}>{o}</option>)}</Select>;

                return <Input key={f.name} {...common} type={f.type ?? 'text'} min={f.type === 'number' ? 1 : undefined} />;
            })}
            <div className="flex flex-wrap gap-3 sm:col-span-2">
                <Button type="submit" variant="dark">Send on WhatsApp</Button>
                <ButtonLink href={resort.tel}>Or call {resort.phone}</ButtonLink>
            </div>
        </form>
    );
}
