/** Opens WhatsApp with the message filled in; the guest presses send. */
export const openWhatsApp = (base: string, lines: (string | false)[]) =>
    window.open(`${base}?text=${encodeURIComponent(lines.filter(Boolean).join('\n'))}`, '_blank', 'noopener');
