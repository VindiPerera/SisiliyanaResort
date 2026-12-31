import { cn } from '@/lib/cn';

export function Stepper({ steps, current }: { steps: string[]; current: number }) {
    return (
        <ol className="flex flex-wrap gap-2">
            {steps.map((step, i) => (
                <li
                    key={step}
                    aria-current={i === current ? 'step' : undefined}
                    className={cn('rounded-full px-4 py-3 text-[13px] font-extrabold', i === current ? 'bg-gold text-ink' : 'border border-line-strong')}
                >
                    {i + 1}. {step}
                </li>
            ))}
        </ol>
    );
}
