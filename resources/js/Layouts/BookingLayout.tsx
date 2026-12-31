import type { ReactNode } from 'react';
import { Stepper } from '@/Components/ui/Stepper';
import SiteLayout from './SiteLayout';

const roomSteps = ['Search', 'Room', 'Details', 'Done'];

type Props = { steps?: string[]; step: number; title: string; intro?: string; summary?: ReactNode; children: ReactNode };

export default function BookingLayout({ steps = roomSteps, step, title, intro, summary, children }: Props) {
    return (
        <SiteLayout>
            <div className="mx-auto flex max-w-6xl flex-col gap-6 px-6 pt-10 pb-20">
                <Stepper steps={steps} current={step} />
                <div>
                    <h1 className="font-display text-5xl font-bold">{title}</h1>
                    {intro && <p className="mt-2 text-muted-dark">{intro}</p>}
                </div>
                <div className="flex flex-col items-start gap-7 lg:flex-row">
                    <div className="w-full min-w-0 flex-[3] rounded-card bg-ivory p-5 text-ink md:p-7">{children}</div>
                    {summary && <aside className="w-full flex-1 rounded-card border border-line-strong bg-surface p-6 lg:min-w-72">{summary}</aside>}
                </div>
            </div>
        </SiteLayout>
    );
}
