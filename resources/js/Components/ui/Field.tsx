import { useId } from 'react';
import type { InputHTMLAttributes, ReactNode, SelectHTMLAttributes, TextareaHTMLAttributes } from 'react';

const control = 'w-full rounded-control border border-field bg-white px-3 text-[15px] font-semibold text-ink aria-invalid:border-[#7a1f10]';

type Common = { label: string; error?: string };

function Wrap({ id, label, error, children }: Common & { id: string; children: ReactNode }) {
    return (
        <div className="flex flex-col gap-1.5">
            <label htmlFor={id} className="text-xs font-extrabold">{label}</label>
            {children}
            {/* Own background keeps the message readable on both dark and ivory sections. */}
            {error && <p id={`${id}-error`} className="rounded-md bg-[#f9dcd3] px-2 py-1 text-xs font-semibold text-[#7a1f10]">{error}</p>}
        </div>
    );
}

const aria = (id: string, error?: string) => ({ id, 'aria-invalid': Boolean(error), 'aria-describedby': error ? `${id}-error` : undefined });

export function Input({ label, error, ...rest }: Common & InputHTMLAttributes<HTMLInputElement>) {
    const id = useId();

    return <Wrap id={id} label={label} error={error}><input {...rest} {...aria(id, error)} className={`${control} h-12`} /></Wrap>;
}

export function Select({ label, error, children, ...rest }: Common & SelectHTMLAttributes<HTMLSelectElement>) {
    const id = useId();

    return <Wrap id={id} label={label} error={error}><select {...rest} {...aria(id, error)} className={`${control} h-12`}>{children}</select></Wrap>;
}

export function Textarea({ label, error, ...rest }: Common & TextareaHTMLAttributes<HTMLTextAreaElement>) {
    const id = useId();

    return <Wrap id={id} label={label} error={error}><textarea rows={4} {...rest} {...aria(id, error)} className={`${control} py-2`} /></Wrap>;
}
