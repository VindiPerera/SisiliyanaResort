import type { ReactNode } from 'react';

export function Panel({ title, children }: { title?: string; children: ReactNode }) {
    return (
        <section className="rounded-2xl border border-portal-line bg-white p-5">
            {title && <h2 className="mb-3 font-display text-2xl font-bold">{title}</h2>}
            {children}
        </section>
    );
}

export function StatCard({ label, value }: { label: string; value: ReactNode }) {
    return (
        <div className="rounded-2xl border border-portal-line bg-white p-4.5">
            <div className="text-[13px] text-muted-light">{label}</div>
            <div className="font-display text-5xl font-bold">{value}</div>
        </div>
    );
}

export function DataTable({ columns, rows, empty }: { columns: string[]; rows: ReactNode[][]; empty?: ReactNode }) {
    if (rows.length === 0 && empty) return <>{empty}</>;

    return (
        <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
                <thead>
                    <tr className="border-b border-portal-line">
                        {columns.map((c) => <th key={c} scope="col" className="px-3 py-2 text-xs font-extrabold text-muted-light uppercase">{c}</th>)}
                    </tr>
                </thead>
                <tbody>
                    {rows.map((row, i) => (
                        <tr key={i} className="border-b border-portal-line last:border-0">
                            {row.map((cell, j) => <td key={j} className="px-3 py-3">{cell}</td>)}
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
