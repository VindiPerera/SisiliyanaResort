const statuses = {
    confirmed: ['Confirmed', 'bg-[#dcecd3] text-[#23521a]'],
    pending: ['Pending', 'bg-[#fbe9c4] text-[#6b4a00]'],
    checked_in: ['Checked in', 'bg-[#d8e6f7] text-[#153e6e]'],
    checked_out: ['Checked out', 'bg-[#e6e2d8] text-[#3d3a30]'],
    cancelled: ['Cancelled', 'bg-[#f9dcd3] text-[#7a1f10]'],
    no_show: ['No-show', 'bg-[#eadcf2] text-[#4f226b]'],
} as const;

export type Status = keyof typeof statuses;

export function StatusBadge({ status }: { status: Status }) {
    const [label, colours] = statuses[status];

    return <span className={`inline-block rounded-full px-2.5 py-1 text-xs font-extrabold whitespace-nowrap ${colours}`}>{label}</span>;
}
