/** Errors that do not belong to a single field, such as "sold out". */
export function FormError({ errors }: { errors: Partial<Record<string, string>> }) {
    const messages = Object.values(errors).filter(Boolean);

    return messages.length ? <div role="alert" className="rounded-control bg-[#f9dcd3] p-4 text-sm font-semibold text-[#7a1f10]">{messages.join(' ')}</div> : null;
}
