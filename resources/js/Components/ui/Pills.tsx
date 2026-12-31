import { cn } from '@/lib/cn';

export function Pills<T extends string>({ options, value, onChange, label }: { options: readonly T[]; value: T; onChange: (v: T) => void; label: string }) {
    return (
        <div role="group" aria-label={label} className="flex flex-wrap gap-3">
            {options.map((option) => (
                <button
                    key={option}
                    type="button"
                    aria-pressed={option === value}
                    onClick={() => onChange(option)}
                    className={cn('h-11 cursor-pointer rounded-full border border-[#8a7530] px-5 text-sm font-extrabold', option === value && 'bg-gold text-ink')}
                >
                    {option}
                </button>
            ))}
        </div>
    );
}
